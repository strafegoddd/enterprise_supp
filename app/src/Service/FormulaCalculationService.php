<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\CalculationRun;
use App\Entity\EntityInstance;
use App\Entity\Formula;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Throwable;

final class FormulaCalculationService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FormulaExpressionEngine $expressionEngine,
    ) {
    }

    public function calculate(
        Formula $formula,
        EntityInstance $entityInstance,
        User $executedBy,
    ): CalculationRun {
        return $this->calculateWithInstances($formula, $entityInstance, [], $executedBy);
    }

    public function calculateWithInstances(
        Formula $formula,
        EntityInstance $primaryInstance,
        array $sourceInstancesByDefinitionId,
        User $executedBy,
    ): CalculationRun {
        $formulaDefinition = $formula->getEntityDefinition();
        $primaryDefinition = $primaryInstance->getEntityDefinition();

        if ((string) $formulaDefinition->getId() !== (string) $primaryDefinition->getId()) {
            throw new \InvalidArgumentException('Основной экземпляр должен соответствовать сущности, для которой создана формула.');
        }

        $domainId = (string) $formulaDefinition->getDomain()->getId();
        $primaryDefinitionId = (string) $formulaDefinition->getId();
        $snapshot = [
            'scope' => 'INSTANCE',
            'entity_instance_id' => $primaryInstance->getId(),
            'primary_instance' => [
                'entity_definition_id' => $primaryDefinitionId,
                'entity_definition_name' => $primaryDefinition->getName(),
                'entity_instance_id' => $primaryInstance->getId(),
                'entity_instance_name' => $primaryInstance->getName(),
            ],
            'selected_instances' => [],
            'variables' => [],
            'measurements' => [],
            'inputs' => [],
        ];
        $snapshot['selected_instances'][$primaryDefinitionId] = $snapshot['primary_instance'];

        try {
            $inputs = $formula->getInputs();
            if ($inputs->isEmpty()) {
                throw new \RuntimeException('У формулы нет входных показателей.');
            }

            $context = [];
            $connection = $this->entityManager->getConnection();
            $hasCrossEntityInput = false;

            foreach ($inputs as $input) {
                $attribute = $input->getAttributeDefinition();
                $sourceDefinition = $attribute->getEntityDefinition();
                $sourceDefinitionId = (string) $sourceDefinition->getId();

                if ((string) $input->getSourceEntityDefinitionId() !== $sourceDefinitionId) {
                    throw new \LogicException('Источник входного показателя не совпадает с его определением сущности.');
                }

                if ((string) $sourceDefinition->getDomain()->getId() !== $domainId) {
                    throw new \LogicException('Все входные показатели формулы должны находиться в одной предметной области.');
                }

                if ($attribute->getDataType() !== 'NUMBER') {
                    throw new \LogicException(sprintf('Показатель "%s" не является числовым.', $attribute->getName()));
                }

                $variableName = $input->getVariableName();
                if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $variableName)) {
                    throw new \LogicException(sprintf('Недопустимое имя переменной: %s', $variableName));
                }

                if ($sourceDefinitionId === $primaryDefinitionId) {
                    $sourceInstance = $primaryInstance;
                } else {
                    $hasCrossEntityInput = true;
                    $sourceInstance = $sourceInstancesByDefinitionId[$sourceDefinitionId] ?? null;
                    if (!$sourceInstance instanceof EntityInstance) {
                        throw new \RuntimeException(sprintf('Выберите экземпляр сущности "%s".', $sourceDefinition->getName()));
                    }
                }

                if ((string) $sourceInstance->getEntityDefinition()->getId() !== $sourceDefinitionId) {
                    throw new \LogicException(sprintf('Экземпляр "%s" не относится к сущности "%s".', $sourceInstance->getName(), $sourceDefinition->getName()));
                }

                $snapshot['selected_instances'][$sourceDefinitionId] = [
                    'entity_definition_id' => $sourceDefinitionId,
                    'entity_definition_name' => $sourceDefinition->getName(),
                    'entity_instance_id' => $sourceInstance->getId(),
                    'entity_instance_name' => $sourceInstance->getName(),
                ];

                $measurement = $connection->fetchAssociative(
                    <<<'SQL'
                    SELECT id, numeric_value, measured_at
                    FROM measurements
                    WHERE entity_instance_id = :instance_id
                      AND attribute_definition_id = :attribute_id
                      AND entity_definition_id = :definition_id
                    ORDER BY measured_at DESC, id DESC
                    LIMIT 1
                    SQL,
                    [
                        'instance_id' => $sourceInstance->getId(),
                        'attribute_id' => $attribute->getId(),
                        'definition_id' => $sourceDefinitionId,
                    ],
                );

                if ($measurement === false) {
                    throw new \RuntimeException(sprintf(
                        'Нет измерений показателя "%s" для объекта "%s".',
                        $attribute->getName(),
                        $sourceInstance->getName(),
                    ));
                }

                $numericValue = (string) $measurement['numeric_value'];
                if (!is_numeric($numericValue)) {
                    throw new \UnexpectedValueException(sprintf('Значение переменной "%s" не является числом.', $variableName));
                }

                $context[$variableName] = (float) $numericValue;
                $snapshot['variables'][$variableName] = $numericValue;
                $snapshot['measurements'][$variableName] = [
                    'measurement_id' => (string) $measurement['id'],
                    'numeric_value' => $numericValue,
                    'measured_at' => (string) $measurement['measured_at'],
                ];
                $snapshot['inputs'][$variableName] = [
                    'attribute_definition_id' => $attribute->getId(),
                    'attribute_name' => $attribute->getName(),
                    'entity_definition_id' => $sourceDefinitionId,
                    'entity_definition_name' => $sourceDefinition->getName(),
                    'entity_instance_id' => $sourceInstance->getId(),
                    'entity_instance_name' => $sourceInstance->getName(),
                    'measurement_id' => (string) $measurement['id'],
                    'numeric_value' => $numericValue,
                    'measured_at' => (string) $measurement['measured_at'],
                    'unit' => $attribute->getUnit(),
                ];
            }

            $snapshot['scope'] = $hasCrossEntityInput ? 'CROSS_ENTITY' : 'INSTANCE';
            $expression = trim($formula->getExpression());
            $this->expressionEngine->validate($expression, array_keys($context), false);
            $result = $this->expressionEngine->evaluate($expression, $context);
            $resultAsFloat = $this->normalizeResult($result);

            $run = new CalculationRun($formula, $primaryInstance, $executedBy, $expression, $snapshot);
            $run->markSuccess(number_format($resultAsFloat, 10, '.', ''));
        } catch (Throwable $exception) {
            $snapshot['calculation_error'] = $exception->getMessage();
            $run = new CalculationRun($formula, $primaryInstance, $executedBy, $formula->getExpression(), $snapshot);
            $run->markError(substr($exception->getMessage(), 0, 60000));
        }

        $this->entityManager->persist($run);
        $this->entityManager->flush();

        return $run;
    }

    /** @param list<EntityInstance> $instances */
    public function calculateCollection(Formula $formula, array $instances, User $executedBy): CalculationRun
    {
        $definition = $formula->getEntityDefinition();
        $definitionId = (string) $definition->getId();
        $snapshot = [
            'scope' => 'COLLECTION',
            'entity_definition_id' => $definitionId,
            'entity_definition_name' => $definition->getName(),
            'selected_instances' => [],
            'variables' => [],
            'measurements' => [],
            'inputs' => [],
        ];

        try {
            if (!$this->expressionEngine->isCollectionExpression($formula->getExpression())) {
                throw new \InvalidArgumentException('Для группового вычисления используйте одну из агрегатных функций.');
            }

            if ($instances === [] || count($instances) > 200) {
                throw new \InvalidArgumentException('Выберите от 1 до 200 экземпляров.');
            }

            $uniqueInstances = [];
            foreach ($instances as $instance) {
                if (!$instance instanceof EntityInstance
                    || (string) $instance->getEntityDefinition()->getId() !== $definitionId) {
                    throw new \InvalidArgumentException('Все выбранные экземпляры должны относиться к основной сущности формулы.');
                }
                $uniqueInstances[(string) $instance->getId()] = $instance;
            }
            $instances = array_values($uniqueInstances);

            if (count($instances) > 200) {
                throw new \InvalidArgumentException('За один запуск можно выбрать не более 200 экземпляров.');
            }

            foreach ($instances as $instance) {
                $snapshot['selected_instances'][] = [
                    'entity_instance_id' => $instance->getId(),
                    'entity_instance_name' => $instance->getName(),
                    'entity_definition_id' => $definitionId,
                    'entity_definition_name' => $definition->getName(),
                ];
            }

            $inputs = $formula->getInputs();
            if ($inputs->isEmpty()) {
                throw new \RuntimeException('У формулы нет входных показателей.');
            }

            $context = [];
            $connection = $this->entityManager->getConnection();

            foreach ($inputs as $input) {
                $attribute = $input->getAttributeDefinition();
                $sourceDefinition = $attribute->getEntityDefinition();
                $sourceDefinitionId = (string) $sourceDefinition->getId();
                $variableName = $input->getVariableName();

                if ($sourceDefinitionId !== $definitionId
                    || (string) $input->getSourceEntityDefinitionId() !== $definitionId) {
                    throw new \LogicException('Групповые вычисления пока поддерживают показатели только основной сущности формулы.');
                }

                if ($attribute->getDataType() !== 'NUMBER') {
                    throw new \LogicException(sprintf('Показатель "%s" не является числовым.', $attribute->getName()));
                }

                if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $variableName)) {
                    throw new \LogicException(sprintf('Недопустимое имя переменной: %s', $variableName));
                }

                $values = [];
                $measurementItems = [];

                foreach ($instances as $instance) {
                    $measurement = $connection->fetchAssociative(
                        <<<'SQL'
                        SELECT id, numeric_value, measured_at
                        FROM measurements
                        WHERE entity_instance_id = :instance_id
                          AND attribute_definition_id = :attribute_id
                          AND entity_definition_id = :definition_id
                        ORDER BY measured_at DESC, id DESC
                        LIMIT 1
                        SQL,
                        [
                            'instance_id' => $instance->getId(),
                            'attribute_id' => $attribute->getId(),
                            'definition_id' => $definitionId,
                        ],
                    );

                    if ($measurement === false) {
                        throw new \RuntimeException(sprintf(
                            'У объекта "%s" отсутствует измерение показателя "%s".',
                            $instance->getName(),
                            $attribute->getName(),
                        ));
                    }

                    $numericValue = (string) $measurement['numeric_value'];
                    if (!is_numeric($numericValue)) {
                        throw new \UnexpectedValueException(sprintf('Значение переменной "%s" не является числом.', $variableName));
                    }

                    $values[] = (float) $numericValue;
                    $measurementItems[] = [
                        'entity_instance_id' => $instance->getId(),
                        'entity_instance_name' => $instance->getName(),
                        'measurement_id' => (string) $measurement['id'],
                        'numeric_value' => $numericValue,
                        'measured_at' => (string) $measurement['measured_at'],
                    ];
                }

                $context[$variableName] = $values;
                $snapshot['variables'][$variableName] = array_map(
                    static fn (float $value): string => (string) $value,
                    $values,
                );
                $snapshot['measurements'][$variableName] = $measurementItems;
                $snapshot['inputs'][$variableName] = [
                    'attribute_definition_id' => $attribute->getId(),
                    'attribute_name' => $attribute->getName(),
                    'entity_definition_id' => $definitionId,
                    'entity_definition_name' => $definition->getName(),
                    'unit' => $attribute->getUnit(),
                    'items' => $measurementItems,
                ];
            }

            $expression = trim($formula->getExpression());
            $this->expressionEngine->validate($expression, array_keys($context), true);
            $result = $this->expressionEngine->evaluate($expression, $context);
            $resultAsFloat = $this->normalizeResult($result);

            $snapshot['instance_count'] = count($instances);
            $run = new CalculationRun($formula, null, $executedBy, $expression, $snapshot);
            $run->markSuccess(number_format($resultAsFloat, 10, '.', ''));
        } catch (Throwable $exception) {
            $snapshot['calculation_error'] = $exception->getMessage();
            $run = new CalculationRun($formula, null, $executedBy, $formula->getExpression(), $snapshot);
            $run->markError(substr($exception->getMessage(), 0, 60000));
        }

        $this->entityManager->persist($run);
        $this->entityManager->flush();

        return $run;
    }

    private function normalizeResult(mixed $result): float
    {
        if (!is_int($result) && !is_float($result) && !is_numeric($result)) {
            throw new \UnexpectedValueException('Формула должна возвращать числовой результат.');
        }

        $resultAsFloat = (float) $result;
        if (!is_finite($resultAsFloat)) {
            throw new \UnexpectedValueException('Результат вычисления не является конечным числом.');
        }

        return $resultAsFloat;
    }
}

<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\AttributeDefinition;
use App\Entity\Domain;
use App\Entity\EntityDefinition;
use App\Entity\EntityInstance;
use App\Entity\Formula;
use App\Entity\FormulaInput;
use App\Entity\Organization;
use App\Entity\User;
use App\Service\FormulaCalculationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

#[AsCommand(
    name: 'app:demo:calculate-distance',
    description: 'Creates and calculates the demo formula speed * duration for Ferrari F1'
)]
final class CalculateDemoFormulaCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FormulaCalculationService $calculationService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $user = $this->entityManager->getRepository(User::class)
                ->findOneBy(['email' => 'demo@example.com']);
            if (!$user instanceof User) {
                throw new \RuntimeException('Не найден пользователь demo@example.com. Сначала создай демонстрационные данные.');
            }

            $organization = $this->entityManager->getRepository(Organization::class)
                ->findOneBy(['name' => 'Тестовая организация', 'createdBy' => $user]);
            if (!$organization instanceof Organization) {
                throw new \RuntimeException('Не найдена организация «Тестовая организация».');
            }

            $domain = $this->entityManager->getRepository(Domain::class)
                ->findOneBy(['organization' => $organization, 'name' => 'Автогонки']);
            if (!$domain instanceof Domain) {
                throw new \RuntimeException('Не найдена предметная область «Автогонки». Сначала создай демонстрационную модель.');
            }

            $entityDefinition = $this->entityManager->getRepository(EntityDefinition::class)
                ->findOneBy(['domain' => $domain, 'name' => 'Машина']);
            if (!$entityDefinition instanceof EntityDefinition) {
                throw new \RuntimeException('Не найдено определение сущности «Машина».');
            }

            $instance = $this->entityManager->getRepository(EntityInstance::class)
                ->findOneBy(['entityDefinition' => $entityDefinition, 'name' => 'Ferrari F1']);
            if (!$instance instanceof EntityInstance) {
                throw new \RuntimeException('Не найден экземпляр «Ferrari F1».');
            }

            $speed = $this->entityManager->getRepository(AttributeDefinition::class)
                ->findOneBy(['entityDefinition' => $entityDefinition, 'code' => 'speed']);
            $duration = $this->entityManager->getRepository(AttributeDefinition::class)
                ->findOneBy(['entityDefinition' => $entityDefinition, 'code' => 'duration']);
            if (!$speed instanceof AttributeDefinition || !$duration instanceof AttributeDefinition) {
                throw new \RuntimeException('Не найдены показатели с кодами speed и duration.');
            }

            $formula = $this->entityManager->getRepository(Formula::class)
                ->findOneBy(['entityDefinition' => $entityDefinition, 'name' => 'Расстояние']);

            if (!$formula instanceof Formula) {
                $formula = new Formula(
                    $entityDefinition,
                    $user,
                    'Расстояние',
                    'speed * duration',
                    'км'
                );
                $this->entityManager->persist($formula);
                // Сначала сохраняем формулу, чтобы получить её ID для formula_inputs.
                $this->entityManager->flush();
            } else {
                $formula->setExpression('speed * duration');
            }

            $expectedInputs = [
                'speed' => $speed,
                'duration' => $duration,
            ];

            foreach ($expectedInputs as $variableName => $attribute) {
                $formulaInput = $this->entityManager->getRepository(FormulaInput::class)
                    ->findOneBy(['formula' => $formula, 'variableName' => $variableName]);

                if (!$formulaInput instanceof FormulaInput) {
                    $formulaInput = new FormulaInput($formula, $attribute, $variableName);
                    $this->entityManager->persist($formulaInput);
                    continue;
                }

                if ((string) $formulaInput->getAttributeDefinition()->getId() !== (string) $attribute->getId()) {
                    throw new \LogicException(sprintf(
                        'Переменная %s уже связана с другим показателем. Проверь formula_inputs.',
                        $variableName
                    ));
                }
            }

            // Проверяем, что в формуле нет лишних входов, не предусмотренных этим примером.
            foreach ($formula->getInputs() as $existingInput) {
                if (!array_key_exists($existingInput->getVariableName(), $expectedInputs)) {
                    throw new \LogicException(sprintf(
                        'У формулы найден неожиданный вход: %s.',
                        $existingInput->getVariableName()
                    ));
                }
            }

            $this->entityManager->flush();

            $run = $this->calculationService->calculate($formula, $instance, $user);

            $output->writeln('');
            $output->writeln(sprintf('Формула: %s', $formula->getExpression()));
            $output->writeln(sprintf('Объект: %s', $instance->getName()));
            $output->writeln(sprintf('Статус: %s', $run->getStatus()));

            if ($run->getStatus() !== 'SUCCESS') {
                $output->writeln('<error>Ошибка: ' . $run->getErrorMessage() . '</error>');
                $output->writeln('Запуск с ошибкой также сохранён в calculation_runs.');
                return Command::FAILURE;
            }

            $output->writeln(sprintf(
                '<info>Результат: %s %s</info>',
                $run->getResultValue(),
                $formula->getResultUnit() ?? ''
            ));
            $output->writeln(sprintf('CalculationRun ID: %s', $run->getId()));

            return Command::SUCCESS;
        } catch (Throwable $exception) {
            $output->writeln('<error>' . $exception->getMessage() . '</error>');
            return Command::FAILURE;
        }
    }
}

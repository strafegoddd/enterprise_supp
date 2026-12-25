<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\FormulaEditorData;
use App\Entity\AttributeDefinition;
use App\Entity\CalculationRun;
use App\Entity\Domain;
use App\Entity\EntityDefinition;
use App\Entity\EntityInstance;
use App\Entity\Formula;
use App\Entity\FormulaInput;
use App\Entity\User;
use App\Form\FormulaType;
use App\Service\CurrentOrganizationContext;
use App\Service\FormulaCalculationService;
use App\Service\FormulaExpressionEngine;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

#[Route('/domains/{domainId}/entities/{entityId}/formulas', name: 'app_formula_')]
final class FormulaController extends AbstractController
{
    public function __construct(private readonly FormulaExpressionEngine $expressionEngine)
    {
    }

    #[Route('', name: 'index', requirements: ['domainId' => '\\d+', 'entityId' => '\\d+'], methods: ['GET'])]
    public function index(
        string $domainId,
        string $entityId,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $domain = $this->findDomain($domainId, $context, $entityManager);
        $definition = $this->findDefinition($entityId, $domain, $entityManager);
        $formulas = $entityManager->getRepository(Formula::class)->findBy(
            ['entityDefinition' => $definition],
            ['name' => 'ASC'],
        );

        return $this->render('formula/index.html.twig', $context + [
            'pageTitle' => 'Формулы · ' . $definition->getName(),
            'domain' => $domain,
            'definition' => $definition,
            'formulas' => $formulas,
            'canManage' => $this->canManage($domain, $context),
        ]);
    }

    #[Route('/new', name: 'new', requirements: ['domainId' => '\\d+', 'entityId' => '\\d+'], methods: ['GET', 'POST'])]
    public function new(
        string $domainId,
        string $entityId,
        Request $request,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $domain = $this->findDomain($domainId, $context, $entityManager);
        $this->denyUnlessCanManage($domain, $context);
        $definition = $this->findDefinition($entityId, $domain, $entityManager);
        $attributes = $this->getNumericAttributes($domain, $entityManager);
        $data = new FormulaEditorData();
        $form = $this->createForm(FormulaType::class, $data, ['attributes' => $attributes]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $selected = $this->resolveSelectedAttributes($data, $attributes, $form);
            $this->validateFormulaData($data, $selected, $definition, $entityManager, $form);

            if (count($form->getErrors(true)) === 0) {
                $formula = new Formula(
                    $definition,
                    $context['currentUser'],
                    trim($data->name),
                    trim($data->expression),
                    $this->normalizeUnit($data->resultUnit),
                );
                $entityManager->persist($formula);

                foreach ($selected as $attribute) {
                    $input = new FormulaInput($formula, $attribute, $attribute->getCode());
                    $entityManager->persist($input);
                }

                $entityManager->flush();
                $this->addFlash('success', 'Формула создана.');

                return $this->redirectToRoute('app_formula_show', [
                    'domainId' => $domain->getId(),
                    'entityId' => $definition->getId(),
                    'formulaId' => $formula->getId(),
                ]);
            }
        }

        return $this->render('formula/form.html.twig', $context + [
            'pageTitle' => 'Новая формула',
            'formTitle' => 'Создание формулы',
            'formDescription' => 'Выберите числовые показатели из сущностей этой предметной области и составьте выражение.',
            'submitLabel' => 'Создать формулу',
            'form' => $form->createView(),
            'domain' => $domain,
            'definition' => $definition,
            'attributes' => $attributes,
            'canManage' => true,
        ]);
    }

    #[Route('/{formulaId}', name: 'show', requirements: ['domainId' => '\\d+', 'entityId' => '\\d+', 'formulaId' => '\\d+'], methods: ['GET'])]
    public function show(
        string $domainId,
        string $entityId,
        string $formulaId,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $domain = $this->findDomain($domainId, $context, $entityManager);
        $definition = $this->findDefinition($entityId, $domain, $entityManager);
        $formula = $this->findFormula($formulaId, $definition, $entityManager);
        $inputs = $entityManager->getRepository(FormulaInput::class)->findBy(
            ['formula' => $formula],
            ['variableName' => 'ASC'],
        );
        $instances = $entityManager->getRepository(EntityInstance::class)->findBy(
            ['entityDefinition' => $definition],
            ['name' => 'ASC'],
        );
        $runs = $entityManager->getRepository(CalculationRun::class)->findBy(
            ['formula' => $formula],
            ['calculatedAt' => 'DESC', 'id' => 'DESC'],
            20,
        );

        $sourceDefinitionsById = [];
        foreach ($inputs as $input) {
            $sourceDefinition = $input->getAttributeDefinition()->getEntityDefinition();
            $sourceDefinitionId = (string) $sourceDefinition->getId();
            if ($sourceDefinitionId !== (string) $definition->getId()) {
                $sourceDefinitionsById[$sourceDefinitionId] = $sourceDefinition;
            }
        }

        $sourceDefinitions = array_values($sourceDefinitionsById);
        usort($sourceDefinitions, static fn (EntityDefinition $a, EntityDefinition $b): int => $a->getName() <=> $b->getName());
        $sourceInstancesByDefinition = [];
        $canCalculate = true;

        foreach ($sourceDefinitions as $sourceDefinition) {
            $sourceDefinitionId = (string) $sourceDefinition->getId();
            $sourceInstancesByDefinition[$sourceDefinitionId] = $entityManager->getRepository(EntityInstance::class)->findBy(
                ['entityDefinition' => $sourceDefinition],
                ['name' => 'ASC'],
            );
            if ($sourceInstancesByDefinition[$sourceDefinitionId] === []) {
                $canCalculate = false;
            }
        }

        return $this->render('formula/show.html.twig', $context + [
            'pageTitle' => $formula->getName(),
            'domain' => $domain,
            'definition' => $definition,
            'formula' => $formula,
            'inputs' => $inputs,
            'instances' => $instances,
            'sourceDefinitions' => $sourceDefinitions,
            'sourceInstancesByDefinition' => $sourceInstancesByDefinition,
            'canCalculate' => $canCalculate,
            'isCollectionFormula' => $this->expressionEngine->isCollectionExpression($formula->getExpression()),
            'runs' => $runs,
            'canManage' => $this->canManage($domain, $context),
        ]);
    }

    #[Route('/{formulaId}/edit', name: 'edit', requirements: ['domainId' => '\\d+', 'entityId' => '\\d+', 'formulaId' => '\\d+'], methods: ['GET', 'POST'])]
    public function edit(
        string $domainId,
        string $entityId,
        string $formulaId,
        Request $request,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $domain = $this->findDomain($domainId, $context, $entityManager);
        $this->denyUnlessCanManage($domain, $context);
        $definition = $this->findDefinition($entityId, $domain, $entityManager);
        $formula = $this->findFormula($formulaId, $definition, $entityManager);
        $attributes = $this->getNumericAttributes($domain, $entityManager);
        $data = new FormulaEditorData();
        $data->name = $formula->getName();
        $data->expression = $formula->getExpression();
        $data->resultUnit = $formula->getResultUnit();
        foreach ($formula->getInputs() as $input) {
            $data->attributeIds[] = (string) $input->getAttributeDefinition()->getId();
        }

        $form = $this->createForm(FormulaType::class, $data, ['attributes' => $attributes]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $selected = $this->resolveSelectedAttributes($data, $attributes, $form);
            $this->validateFormulaData($data, $selected, $definition, $entityManager, $form, $formula);

            if (count($form->getErrors(true)) === 0) {
                $connection = $entityManager->getConnection();
                $connection->beginTransaction();

                try {
                    foreach ($formula->getInputs()->toArray() as $oldInput) {
                        $formula->getInputs()->removeElement($oldInput);
                        $oldInput->getAttributeDefinition()->getFormulaInputs()->removeElement($oldInput);
                        $entityManager->remove($oldInput);
                    }
                    $entityManager->flush();

                    $formula
                        ->setName(trim($data->name))
                        ->setExpression(trim($data->expression))
                        ->setResultUnit($this->normalizeUnit($data->resultUnit));

                    foreach ($selected as $attribute) {
                        $input = new FormulaInput($formula, $attribute, $attribute->getCode());
                        $entityManager->persist($input);
                    }

                    $entityManager->flush();
                    $connection->commit();
                    $this->addFlash('success', 'Формула обновлена. История предыдущих вычислений сохранена.');

                    return $this->redirectToRoute('app_formula_show', [
                        'domainId' => $domain->getId(),
                        'entityId' => $definition->getId(),
                        'formulaId' => $formula->getId(),
                    ]);
                } catch (Throwable $exception) {
                    $connection->rollBack();
                    $entityManager->clear();
                    throw $exception;
                }
            }
        }

        return $this->render('formula/form.html.twig', $context + [
            'pageTitle' => 'Редактирование формулы',
            'formTitle' => 'Редактирование формулы',
            'formDescription' => 'Измените выражение или набор показателей из сущностей этой предметной области.',
            'submitLabel' => 'Сохранить изменения',
            'form' => $form->createView(),
            'domain' => $domain,
            'definition' => $definition,
            'formula' => $formula,
            'attributes' => $attributes,
            'canManage' => true,
        ]);
    }

    #[Route('/{formulaId}/delete', name: 'delete', requirements: ['domainId' => '\\d+', 'entityId' => '\\d+', 'formulaId' => '\\d+'], methods: ['POST'])]
    public function delete(
        string $domainId,
        string $entityId,
        string $formulaId,
        Request $request,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $domain = $this->findDomain($domainId, $context, $entityManager);
        $this->denyUnlessCanManage($domain, $context);
        $definition = $this->findDefinition($entityId, $domain, $entityManager);
        $formula = $this->findFormula($formulaId, $definition, $entityManager);

        if (!$this->isCsrfTokenValid('delete-formula-' . $formula->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Недействительный CSRF-токен.');
        }

        if (!$formula->getCalculationRuns()->isEmpty()) {
            $this->addFlash('error', 'Нельзя удалить формулу, для которой уже есть история вычислений.');

            return $this->redirectToRoute('app_formula_show', [
                'domainId' => $domain->getId(),
                'entityId' => $definition->getId(),
                'formulaId' => $formula->getId(),
            ]);
        }

        foreach ($formula->getInputs()->toArray() as $input) {
            $entityManager->remove($input);
        }
        $entityManager->flush();
        $entityManager->remove($formula);
        $entityManager->flush();
        $this->addFlash('success', 'Формула удалена.');

        return $this->redirectToRoute('app_formula_index', [
            'domainId' => $domain->getId(),
            'entityId' => $definition->getId(),
        ]);
    }

    #[Route('/{formulaId}/calculate/{instanceId}', name: 'calculate', requirements: ['domainId' => '\\d+', 'entityId' => '\\d+', 'formulaId' => '\\d+', 'instanceId' => '\\d+'], methods: ['POST'])]
    public function calculate(
        string $domainId,
        string $entityId,
        string $formulaId,
        string $instanceId,
        Request $request,
        CurrentOrganizationContext $organizationContext,
        FormulaCalculationService $calculationService,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $domain = $this->findDomain($domainId, $context, $entityManager);
        $definition = $this->findDefinition($entityId, $domain, $entityManager);
        $formula = $this->findFormula($formulaId, $definition, $entityManager);
        $user = $context['currentUser'] ?? null;

        if ($user === null || ($context['membership'] ?? null) === null) {
            throw $this->createAccessDeniedException('Для вычисления необходимо быть участником организации.');
        }

        if (!$this->isCsrfTokenValid('calculate-formula-' . $formula->getId() . '-' . $instanceId, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Недействительный CSRF-токен.');
        }

        $instance = $entityManager->getRepository(EntityInstance::class)->findOneBy([
            'id' => $instanceId,
            'entityDefinition' => $definition,
        ]);

        if (!$instance instanceof EntityInstance) {
            throw $this->createNotFoundException('Экземпляр сущности не найден.');
        }

        $submitted = $request->request->all();
        $submittedSourceInstances = $submitted['source_instances'] ?? [];
        if (!is_array($submittedSourceInstances)) {
            throw new BadRequestHttpException('Некорректный список выбранных экземпляров.');
        }

        $sourceDefinitionsById = [];
        foreach ($formula->getInputs() as $input) {
            $sourceDefinition = $input->getAttributeDefinition()->getEntityDefinition();
            $sourceDefinitionId = (string) $sourceDefinition->getId();
            if ($sourceDefinitionId !== (string) $definition->getId()) {
                $sourceDefinitionsById[$sourceDefinitionId] = $sourceDefinition;
            }
        }

        $sourceInstancesByDefinitionId = [];
        foreach ($sourceDefinitionsById as $sourceDefinitionId => $sourceDefinition) {
            $selectedInstanceId = $submittedSourceInstances[$sourceDefinitionId] ?? null;
            if (!is_string($selectedInstanceId) && !is_int($selectedInstanceId)) {
                $this->addFlash('error', sprintf('Выберите экземпляр сущности «%s».', $sourceDefinition->getName()));

                return $this->redirectToRoute('app_formula_show', [
                    'domainId' => $domain->getId(),
                    'entityId' => $definition->getId(),
                    'formulaId' => $formula->getId(),
                ]);
            }

            $sourceInstance = $entityManager->getRepository(EntityInstance::class)->findOneBy([
                'id' => (string) $selectedInstanceId,
                'entityDefinition' => $sourceDefinition,
            ]);

            if (!$sourceInstance instanceof EntityInstance) {
                throw $this->createNotFoundException('Выбранный экземпляр связанной сущности не найден.');
            }

            $sourceInstancesByDefinitionId[$sourceDefinitionId] = $sourceInstance;
        }

        $run = $calculationService->calculateWithInstances(
            $formula,
            $instance,
            $sourceInstancesByDefinitionId,
            $user,
        );
        if ($run->getStatus() === 'SUCCESS') {
            $this->addFlash('success', 'Результат вычисления: ' . $run->getResultValue() . ($formula->getResultUnit() ? ' ' . $formula->getResultUnit() : ''));
        } else {
            $this->addFlash('error', 'Вычисление завершилось ошибкой: ' . $run->getErrorMessage());
        }

        return $this->redirectToRoute('app_formula_show', [
            'domainId' => $domain->getId(),
            'entityId' => $definition->getId(),
            'formulaId' => $formula->getId(),
        ]);
    }

    #[Route('/{formulaId}/calculate-collection', name: 'calculate_collection', requirements: ['domainId' => '\\d+', 'entityId' => '\\d+', 'formulaId' => '\\d+'], methods: ['POST'])]
    public function calculateCollection(
        string $domainId,
        string $entityId,
        string $formulaId,
        Request $request,
        CurrentOrganizationContext $organizationContext,
        FormulaCalculationService $calculationService,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $domain = $this->findDomain($domainId, $context, $entityManager);
        $definition = $this->findDefinition($entityId, $domain, $entityManager);
        $formula = $this->findFormula($formulaId, $definition, $entityManager);
        $user = $context['currentUser'] ?? null;

        if ($user === null || ($context['membership'] ?? null) === null) {
            throw $this->createAccessDeniedException('Для вычисления необходимо быть участником организации.');
        }

        if (!$this->expressionEngine->isCollectionExpression($formula->getExpression())) {
            throw new BadRequestHttpException('Формула не содержит агрегатных функций.');
        }

        if (!$this->isCsrfTokenValid('calculate-formula-collection-' . $formula->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Недействительный CSRF-токен.');
        }

        $submitted = $request->request->all();
        $submittedIds = $submitted['instance_ids'] ?? null;
        if (!is_array($submittedIds) || $submittedIds === [] || count($submittedIds) > 200) {
            throw new BadRequestHttpException('Выберите от 1 до 200 экземпляров.');
        }

        $ids = [];
        foreach ($submittedIds as $id) {
            if ((!is_string($id) && !is_int($id)) || !preg_match('/^\\d+$/D', (string) $id)) {
                throw new BadRequestHttpException('Список экземпляров содержит некорректный идентификатор.');
            }
            $ids[(string) $id] = (string) $id;
        }
        $ids = array_values($ids);

        $foundInstances = $entityManager->getRepository(EntityInstance::class)->findBy([
            'id' => $ids,
            'entityDefinition' => $definition,
        ]);
        $instancesById = [];
        foreach ($foundInstances as $instance) {
            $instancesById[(string) $instance->getId()] = $instance;
        }

        if (count($instancesById) !== count($ids)) {
            throw $this->createNotFoundException('Один или несколько выбранных экземпляров не найдены.');
        }

        $instances = [];
        foreach ($ids as $id) {
            $instances[] = $instancesById[$id];
        }

        $run = $calculationService->calculateCollection($formula, $instances, $user);
        if ($run->getStatus() === 'SUCCESS') {
            $this->addFlash('success', 'Результат группового вычисления: ' . $run->getResultValue() . ($formula->getResultUnit() ? ' ' . $formula->getResultUnit() : ''));
        } else {
            $this->addFlash('error', 'Групповое вычисление завершилось ошибкой: ' . $run->getErrorMessage());
        }

        return $this->redirectToRoute('app_formula_show', [
            'domainId' => $domain->getId(),
            'entityId' => $definition->getId(),
            'formulaId' => $formula->getId(),
        ]);
    }

    private function findDomain(string $domainId, array $context, EntityManagerInterface $entityManager): Domain
    {
        if (($context['organization'] ?? null) === null) {
            throw $this->createNotFoundException('Организация не найдена.');
        }

        $domain = $entityManager->getRepository(Domain::class)->findOneBy([
            'id' => $domainId,
            'organization' => $context['organization'],
        ]);

        if (!$domain instanceof Domain) {
            throw $this->createNotFoundException('Предметная область не найдена.');
        }

        return $domain;
    }

    private function findDefinition(string $entityId, Domain $domain, EntityManagerInterface $entityManager): EntityDefinition
    {
        $definition = $entityManager->getRepository(EntityDefinition::class)->findOneBy([
            'id' => $entityId,
            'domain' => $domain,
        ]);

        if (!$definition instanceof EntityDefinition) {
            throw $this->createNotFoundException('Сущность не найдена.');
        }

        return $definition;
    }

    private function findFormula(string $formulaId, EntityDefinition $definition, EntityManagerInterface $entityManager): Formula
    {
        $formula = $entityManager->getRepository(Formula::class)->findOneBy([
            'id' => $formulaId,
            'entityDefinition' => $definition,
        ]);

        if (!$formula instanceof Formula) {
            throw $this->createNotFoundException('Формула не найдена.');
        }

        return $formula;
    }

    private function getNumericAttributes(Domain $domain, EntityManagerInterface $entityManager): array
    {
        return $entityManager->getRepository(AttributeDefinition::class)
            ->createQueryBuilder('attr')
            ->innerJoin('attr.entityDefinition', 'entityDef')
            ->andWhere('entityDef.domain = :domain')
            ->andWhere('attr.dataType = :dataType')

            ->setParameter('domain', $domain)
            ->setParameter('dataType', 'NUMBER')
            ->orderBy('entityDef.name', 'ASC')
            ->addOrderBy('attr.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    private function resolveSelectedAttributes(FormulaEditorData $data, array $availableAttributes, FormInterface $form): array
    {
        $availableById = [];
        foreach ($availableAttributes as $attribute) {
            $availableById[(string) $attribute->getId()] = $attribute;
        }

        $selected = [];
        foreach (array_unique(array_map('strval', $data->attributeIds)) as $id) {
            if (!isset($availableById[$id])) {
                $form->get('attributeIds')->addError(new FormError('Выбран недопустимый показатель.'));
                continue;
            }
            $selected[] = $availableById[$id];
        }

        if ($selected === []) {
            $form->get('attributeIds')->addError(new FormError('Выберите хотя бы один показатель.'));
        }

        return $selected;
    }

    private function validateFormulaData(
        FormulaEditorData $data,
        array $selectedAttributes,
        EntityDefinition $definition,
        EntityManagerInterface $entityManager,
        FormInterface $form,
        ?Formula $currentFormula = null,
    ): void {
        $duplicate = $entityManager->getRepository(Formula::class)->findOneBy([
            'entityDefinition' => $definition,
            'name' => trim($data->name),
        ]);

        if ($duplicate !== null && $duplicate->getId() !== $currentFormula?->getId()) {
            $form->get('name')->addError(new FormError('У этой сущности уже есть формула с таким названием.'));
        }

        $expression = trim($data->expression);
        $collection = $this->expressionEngine->isCollectionExpression($expression);
        $selectedCodes = [];
        $codeOwners = [];

        foreach ($selectedAttributes as $attribute) {
            $attributeDefinition = $attribute->getEntityDefinition();
            $attributeDomainId = (string) $attributeDefinition->getDomain()->getId();

            if ($attributeDomainId !== (string) $definition->getDomain()->getId()
                || $attribute->getDataType() !== 'NUMBER') {
                $form->get('attributeIds')->addError(new FormError('Можно использовать только числовые показатели этой предметной области.'));
                return;
            }

            if ($collection && (string) $attributeDefinition->getId() !== (string) $definition->getId()) {
                $form->get('attributeIds')->addError(new FormError('Для групповых вычислений выбирайте показатели только основной сущности.'));
                return;
            }

            $code = $attribute->getCode();
            if (isset($codeOwners[$code])) {
                $form->get('attributeIds')->addError(new FormError(sprintf(
                    'Код "%s" встречается у нескольких выбранных показателей. Измените один из кодов, чтобы переменные формулы не совпадали.',
                    $code,
                )));
                return;
            }

            $codeOwners[$code] = true;
            $selectedCodes[] = $code;
        }

        try {
            $this->expressionEngine->validate($expression, $selectedCodes, $collection);
        } catch (Throwable $exception) {
            $form->get('expression')->addError(new FormError($exception->getMessage()));
        }
    }

    private function normalizeUnit(?string $unit): ?string
    {
        $unit = trim((string) $unit);
        return $unit === '' ? null : $unit;
    }

    private function canManage(Domain $domain, array $context): bool
    {
        $membership = $context['membership'] ?? null;
        $currentUser = $context['currentUser'] ?? null;

        return $membership !== null && $currentUser !== null && (
            $membership->getRole() === 'ADMIN'
            || $domain->getCreatedBy()->getId() === $currentUser->getId()
        );
    }

    private function denyUnlessCanManage(Domain $domain, array $context): void
    {
        if (!$this->canManage($domain, $context)) {
            throw $this->createAccessDeniedException('У вас нет прав на изменение формул.');
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\AttributeDefinition;
use App\Entity\Domain;
use App\Entity\EntityDefinition;
use App\Form\AttributeDefinitionType;
use App\Service\CurrentOrganizationContext;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/domains/{domainId}/entities/{entityId}/attributes', name: 'app_attribute_definition_')]
final class AttributeDefinitionController extends AbstractController
{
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

        $attribute = new AttributeDefinition($definition, '', '');
        $form = $this->createForm(AttributeDefinitionType::class, $attribute);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $attribute->setCode(strtolower(trim($attribute->getCode())));
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $this->addDuplicateErrors($form, $definition, $attribute, $entityManager);

            if (count($form->getErrors(true)) === 0) {
                $entityManager->persist($attribute);
                $entityManager->flush();
                $this->addFlash('success', 'Показатель создан.');

                return $this->redirectToRoute('app_entity_definition_show', [
                    'domainId' => $domain->getId(),
                    'id' => $definition->getId(),
                ]);
            }
        }

        return $this->render('attribute_definition/form.html.twig', $context + [
            'pageTitle' => 'Новый показатель',
            'formTitle' => 'Добавление показателя',
            'formDescription' => 'Определите показатель для сущности «' . $definition->getName() . '».',
            'submitLabel' => 'Добавить показатель',
            'form' => $form->createView(),
            'domain' => $domain,
            'definition' => $definition,
        ]);
    }

    #[Route('/{attributeId}/edit', name: 'edit', requirements: ['domainId' => '\\d+', 'entityId' => '\\d+', 'attributeId' => '\\d+'], methods: ['GET', 'POST'])]
    public function edit(
        string $domainId,
        string $entityId,
        string $attributeId,
        Request $request,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $domain = $this->findDomain($domainId, $context, $entityManager);
        $this->denyUnlessCanManage($domain, $context);
        $definition = $this->findDefinition($entityId, $domain, $entityManager);
        $attribute = $this->findAttribute($attributeId, $definition, $entityManager);
        $originalCode = $attribute->getCode();

        $form = $this->createForm(AttributeDefinitionType::class, $attribute);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $attribute->setCode(strtolower(trim($attribute->getCode())));
        }

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$attribute->getFormulaInputs()->isEmpty() && $attribute->getCode() !== $originalCode) {
                $form->get('code')->addError(new FormError('Нельзя менять системный код показателя, который уже используется в формулах.'));
            }

            $this->addDuplicateErrors($form, $definition, $attribute, $entityManager);

            if (count($form->getErrors(true)) === 0) {
                $entityManager->flush();
                $this->addFlash('success', 'Изменения показателя сохранены.');

                return $this->redirectToRoute('app_entity_definition_show', [
                    'domainId' => $domain->getId(),
                    'id' => $definition->getId(),
                ]);
            }
        }

        return $this->render('attribute_definition/form.html.twig', $context + [
            'pageTitle' => 'Редактирование показателя',
            'formTitle' => 'Редактирование показателя',
            'formDescription' => 'Измените название, код или единицу измерения.',
            'submitLabel' => 'Сохранить изменения',
            'form' => $form->createView(),
            'domain' => $domain,
            'definition' => $definition,
            'attribute' => $attribute,
        ]);
    }

    #[Route('/{attributeId}/delete', name: 'delete', requirements: ['domainId' => '\\d+', 'entityId' => '\\d+', 'attributeId' => '\\d+'], methods: ['POST'])]
    public function delete(
        string $domainId,
        string $entityId,
        string $attributeId,
        Request $request,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $domain = $this->findDomain($domainId, $context, $entityManager);
        $this->denyUnlessCanManage($domain, $context);
        $definition = $this->findDefinition($entityId, $domain, $entityManager);
        $attribute = $this->findAttribute($attributeId, $definition, $entityManager);

        if (!$this->isCsrfTokenValid('delete-attribute-' . $attribute->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Недействительный CSRF-токен.');
        }

        if (!$attribute->getMeasurements()->isEmpty() || !$attribute->getFormulaInputs()->isEmpty()) {
            $this->addFlash('error', 'Нельзя удалить показатель, который используется в измерениях или формулах.');

            return $this->redirectToRoute('app_entity_definition_show', [
                'domainId' => $domain->getId(),
                'id' => $definition->getId(),
            ]);
        }

        $entityManager->remove($attribute);
        $entityManager->flush();
        $this->addFlash('success', 'Показатель удалён.');

        return $this->redirectToRoute('app_entity_definition_show', [
            'domainId' => $domain->getId(),
            'id' => $definition->getId(),
        ]);
    }

    private function findDomain(string $domainId, array $context, EntityManagerInterface $entityManager): Domain
    {
        if ($context['organization'] === null) {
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

    private function findAttribute(string $attributeId, EntityDefinition $definition, EntityManagerInterface $entityManager): AttributeDefinition
    {
        $attribute = $entityManager->getRepository(AttributeDefinition::class)->findOneBy([
            'id' => $attributeId,
            'entityDefinition' => $definition,
        ]);

        if (!$attribute instanceof AttributeDefinition) {
            throw $this->createNotFoundException('Показатель не найден.');
        }

        return $attribute;
    }

    private function canManage(Domain $domain, array $context): bool
    {
        if ($context['membership'] === null || $context['currentUser'] === null) {
            return false;
        }

        return $context['membership']->getRole() === 'ADMIN'
            || $domain->getCreatedBy()->getId() === $context['currentUser']->getId();
    }

    private function denyUnlessCanManage(Domain $domain, array $context): void
    {
        if (!$this->canManage($domain, $context)) {
            throw $this->createAccessDeniedException('У вас нет прав на изменение этой предметной области.');
        }
    }

    private function addDuplicateErrors(
        FormInterface $form,
        EntityDefinition $definition,
        AttributeDefinition $attribute,
        EntityManagerInterface $entityManager,
    ): void {
        $repository = $entityManager->getRepository(AttributeDefinition::class);
        $byName = $repository->findOneBy([
            'entityDefinition' => $definition,
            'name' => $attribute->getName(),
        ]);
        $byCode = $repository->findOneBy([
            'entityDefinition' => $definition,
            'code' => $attribute->getCode(),
        ]);

        if ($byName !== null && $byName->getId() !== $attribute->getId()) {
            $form->get('name')->addError(new FormError('У этой сущности уже есть показатель с таким названием.'));
        }

        if ($byCode !== null && $byCode->getId() !== $attribute->getId()) {
            $form->get('code')->addError(new FormError('У этой сущности уже есть показатель с таким системным кодом.'));
        }
    }
}

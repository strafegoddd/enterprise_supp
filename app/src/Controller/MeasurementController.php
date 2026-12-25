<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\AttributeDefinition;
use App\Entity\Domain;
use App\Entity\EntityDefinition;
use App\Entity\EntityInstance;
use App\Entity\Measurement;
use App\Form\MeasurementType;
use App\Service\CurrentOrganizationContext;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/domains/{domainId}/entities/{entityId}/instances/{instanceId}/measurements', name: 'app_measurement_')]
final class MeasurementController extends AbstractController
{
    #[Route('/{attributeId}/new', name: 'new', requirements: ['domainId' => '\\d+', 'entityId' => '\\d+', 'instanceId' => '\\d+', 'attributeId' => '\\d+'], methods: ['GET', 'POST'])]
    public function new(
        string $domainId,
        string $entityId,
        string $instanceId,
        string $attributeId,
        Request $request,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $domain = $this->findDomain($domainId, $context, $entityManager);
        $this->denyUnlessCanManage($domain, $context);
        $definition = $this->findDefinition($entityId, $domain, $entityManager);
        $instance = $this->findInstance($instanceId, $definition, $entityManager);
        $attribute = $this->findAttribute($attributeId, $definition, $entityManager);
        $this->assertNumericAttribute($attribute);

        $currentUser = $context['currentUser'] ?? null;
        if ($currentUser === null) {
            throw $this->createAccessDeniedException('Не удалось определить пользователя.');
        }

        $measurement = new Measurement(
            $instance,
            $attribute,
            $currentUser,
            '0.000000',
            new \DateTimeImmutable('now', new \DateTimeZone('UTC')),
        );
        $form = $this->createForm(MeasurementType::class, $measurement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($measurement);
            $entityManager->flush();
            $this->addFlash('success', 'Измерение добавлено в историю.');

            return $this->redirectToRoute('app_entity_instance_show', [
                'domainId' => $domain->getId(),
                'entityId' => $definition->getId(),
                'instanceId' => $instance->getId(),
            ]);
        }

        return $this->render('measurement/form.html.twig', $context + [
            'pageTitle' => 'Новое измерение',
            'formTitle' => 'Добавление измерения',
            'formDescription' => 'Показатель «' . $attribute->getName() . '» · ' . $instance->getName(),
            'submitLabel' => 'Добавить измерение',
            'form' => $form->createView(),
            'domain' => $domain,
            'definition' => $definition,
            'instance' => $instance,
            'attribute' => $attribute,
        ]);
    }

    #[Route('/{measurementId}/edit', name: 'edit', requirements: ['domainId' => '\\d+', 'entityId' => '\\d+', 'instanceId' => '\\d+', 'measurementId' => '\\d+'], methods: ['GET', 'POST'])]
    public function edit(
        string $domainId,
        string $entityId,
        string $instanceId,
        string $measurementId,
        Request $request,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $domain = $this->findDomain($domainId, $context, $entityManager);
        $this->denyUnlessCanManage($domain, $context);
        $definition = $this->findDefinition($entityId, $domain, $entityManager);
        $instance = $this->findInstance($instanceId, $definition, $entityManager);

        $measurement = $entityManager->getRepository(Measurement::class)->findOneBy([
            'id' => $measurementId,
            'entityInstance' => $instance,
        ]);

        if (!$measurement instanceof Measurement) {
            throw $this->createNotFoundException('Измерение не найдено.');
        }

        $attribute = $measurement->getAttributeDefinition();
        $this->assertNumericAttribute($attribute);
        $form = $this->createForm(MeasurementType::class, $measurement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Измерение обновлено. Остальные записи истории сохранены.');

            return $this->redirectToRoute('app_entity_instance_show', [
                'domainId' => $domain->getId(),
                'entityId' => $definition->getId(),
                'instanceId' => $instance->getId(),
            ]);
        }

        return $this->render('measurement/form.html.twig', $context + [
            'pageTitle' => 'Редактирование измерения',
            'formTitle' => 'Редактирование измерения',
            'formDescription' => 'Показатель «' . $attribute->getName() . '» · ' . $instance->getName(),
            'submitLabel' => 'Сохранить изменения',
            'form' => $form->createView(),
            'domain' => $domain,
            'definition' => $definition,
            'instance' => $instance,
            'attribute' => $attribute,
            'measurement' => $measurement,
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

    private function findInstance(string $instanceId, EntityDefinition $definition, EntityManagerInterface $entityManager): EntityInstance
    {
        $instance = $entityManager->getRepository(EntityInstance::class)->findOneBy([
            'id' => $instanceId,
            'entityDefinition' => $definition,
        ]);

        if (!$instance instanceof EntityInstance) {
            throw $this->createNotFoundException('Объект не найден.');
        }

        return $instance;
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

    private function assertNumericAttribute(AttributeDefinition $attribute): void
    {
        if ($attribute->getDataType() !== 'NUMBER') {
            throw $this->createNotFoundException('Этот тип показателя пока не поддерживается для измерений.');
        }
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
            throw $this->createAccessDeniedException('У вас нет прав на изменение этой предметной области.');
        }
    }
}

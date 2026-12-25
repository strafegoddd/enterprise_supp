<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Domain;
use App\Entity\EntityDefinition;
use App\Entity\EntityInstance;
use App\Entity\Measurement;
use App\Form\EntityInstanceType;
use App\Service\CurrentOrganizationContext;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/domains/{domainId}/entities/{entityId}/instances', name: 'app_entity_instance_')]
final class EntityInstanceController extends AbstractController
{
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
        $instances = $entityManager->getRepository(EntityInstance::class)->findBy(
            ['entityDefinition' => $definition],
            ['name' => 'ASC'],
        );

        return $this->render('entity_instance/index.html.twig', $context + [
            'pageTitle' => 'Объекты · ' . $definition->getName(),
            'domain' => $domain,
            'definition' => $definition,
            'instances' => $instances,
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

        $instance = new EntityInstance($definition, '');
        $form = $this->createForm(EntityInstanceType::class, $instance);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $duplicate = $entityManager->getRepository(EntityInstance::class)->findOneBy([
                'entityDefinition' => $definition,
                'name' => $instance->getName(),
            ]);

            if ($duplicate !== null) {
                $form->get('name')->addError(new FormError('У этой сущности уже есть объект с таким названием.'));
            } else {
                $entityManager->persist($instance);
                $entityManager->flush();
                $this->addFlash('success', 'Объект создан.');

                return $this->redirectToRoute('app_entity_instance_show', [
                    'domainId' => $domain->getId(),
                    'entityId' => $definition->getId(),
                    'instanceId' => $instance->getId(),
                ]);
            }
        }

        return $this->render('entity_instance/form.html.twig', $context + [
            'pageTitle' => 'Новый объект',
            'formTitle' => 'Создание объекта',
            'formDescription' => 'Создайте экземпляр сущности «' . $definition->getName() . '».',
            'submitLabel' => 'Создать объект',
            'form' => $form->createView(),
            'domain' => $domain,
            'definition' => $definition,
        ]);
    }

    #[Route('/{instanceId}', name: 'show', requirements: ['domainId' => '\\d+', 'entityId' => '\\d+', 'instanceId' => '\\d+'], methods: ['GET'])]
    public function show(
        string $domainId,
        string $entityId,
        string $instanceId,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $domain = $this->findDomain($domainId, $context, $entityManager);
        $definition = $this->findDefinition($entityId, $domain, $entityManager);
        $instance = $this->findInstance($instanceId, $definition, $entityManager);
        $attributes = $entityManager->getRepository(\App\Entity\AttributeDefinition::class)->findBy(
            ['entityDefinition' => $definition],
            ['name' => 'ASC'],
        );
        $measurements = $entityManager->getRepository(Measurement::class)->findBy(
            ['entityInstance' => $instance],
            ['measuredAt' => 'DESC', 'id' => 'DESC'],
        );
        $measurementsByAttribute = [];

        foreach ($measurements as $measurement) {
            $attributeId = (string) $measurement->getAttributeDefinition()->getId();
            $measurementsByAttribute[$attributeId][] = $measurement;
        }

        return $this->render('entity_instance/show.html.twig', $context + [
            'pageTitle' => $instance->getName(),
            'domain' => $domain,
            'definition' => $definition,
            'instance' => $instance,
            'attributes' => $attributes,
            'measurementsByAttribute' => $measurementsByAttribute,
            'canManage' => $this->canManage($domain, $context),
        ]);
    }

    #[Route('/{instanceId}/edit', name: 'edit', requirements: ['domainId' => '\\d+', 'entityId' => '\\d+', 'instanceId' => '\\d+'], methods: ['GET', 'POST'])]
    public function edit(
        string $domainId,
        string $entityId,
        string $instanceId,
        Request $request,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $domain = $this->findDomain($domainId, $context, $entityManager);
        $this->denyUnlessCanManage($domain, $context);
        $definition = $this->findDefinition($entityId, $domain, $entityManager);
        $instance = $this->findInstance($instanceId, $definition, $entityManager);

        $form = $this->createForm(EntityInstanceType::class, $instance);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $duplicate = $entityManager->getRepository(EntityInstance::class)->findOneBy([
                'entityDefinition' => $definition,
                'name' => $instance->getName(),
            ]);

            if ($duplicate !== null && $duplicate->getId() !== $instance->getId()) {
                $form->get('name')->addError(new FormError('У этой сущности уже есть объект с таким названием.'));
            } else {
                $entityManager->flush();
                $this->addFlash('success', 'Изменения сохранены.');

                return $this->redirectToRoute('app_entity_instance_show', [
                    'domainId' => $domain->getId(),
                    'entityId' => $definition->getId(),
                    'instanceId' => $instance->getId(),
                ]);
            }
        }

        return $this->render('entity_instance/form.html.twig', $context + [
            'pageTitle' => 'Редактирование объекта',
            'formTitle' => 'Редактирование объекта',
            'formDescription' => 'Измените название или описание экземпляра сущности.',
            'submitLabel' => 'Сохранить изменения',
            'form' => $form->createView(),
            'domain' => $domain,
            'definition' => $definition,
            'instance' => $instance,
        ]);
    }

    #[Route('/{instanceId}/delete', name: 'delete', requirements: ['domainId' => '\\d+', 'entityId' => '\\d+', 'instanceId' => '\\d+'], methods: ['POST'])]
    public function delete(
        string $domainId,
        string $entityId,
        string $instanceId,
        Request $request,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $domain = $this->findDomain($domainId, $context, $entityManager);
        $this->denyUnlessCanManage($domain, $context);
        $definition = $this->findDefinition($entityId, $domain, $entityManager);
        $instance = $this->findInstance($instanceId, $definition, $entityManager);

        if (!$this->isCsrfTokenValid('delete-entity-instance-' . $instance->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Недействительный CSRF-токен.');
        }

        if (!$instance->getMeasurements()->isEmpty() || !$instance->getCalculationRuns()->isEmpty()) {
            $this->addFlash('error', 'Нельзя удалить объект, пока у него есть измерения или результаты вычислений.');

            return $this->redirectToRoute('app_entity_instance_show', [
                'domainId' => $domain->getId(),
                'entityId' => $definition->getId(),
                'instanceId' => $instance->getId(),
            ]);
        }

        $entityManager->remove($instance);
        $entityManager->flush();
        $this->addFlash('success', 'Объект удалён.');

        return $this->redirectToRoute('app_entity_instance_index', [
            'domainId' => $domain->getId(),
            'entityId' => $definition->getId(),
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

<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Domain;
use App\Entity\EntityDefinition;
use App\Form\EntityDefinitionType;
use App\Service\CurrentOrganizationContext;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/domains/{domainId}/entities', name: 'app_entity_definition_')]
final class EntityDefinitionController extends AbstractController
{
    #[Route('', name: 'index', requirements: ['domainId' => '\\d+'], methods: ['GET'])]
    public function index(
        string $domainId,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $domain = $this->findDomain($domainId, $context, $entityManager);
        $definitions = $entityManager->getRepository(EntityDefinition::class)->findBy(
            ['domain' => $domain],
            ['name' => 'ASC'],
        );

        return $this->render('entity_definition/index.html.twig', $context + [
            'pageTitle' => 'Сущности · ' . $domain->getName(),
            'domain' => $domain,
            'definitions' => $definitions,
            'canManage' => $this->canManage($domain, $context),
        ]);
    }

    #[Route('/new', name: 'new', requirements: ['domainId' => '\\d+'], methods: ['GET', 'POST'])]
    public function new(
        string $domainId,
        Request $request,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $domain = $this->findDomain($domainId, $context, $entityManager);
        $this->denyUnlessCanManage($domain, $context);

        $definition = new EntityDefinition($domain, '');
        $form = $this->createForm(EntityDefinitionType::class, $definition);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $duplicate = $entityManager->getRepository(EntityDefinition::class)->findOneBy([
                'domain' => $domain,
                'name' => $definition->getName(),
            ]);

            if ($duplicate !== null) {
                $form->get('name')->addError(new FormError('В этой предметной области уже есть сущность с таким названием.'));
            } else {
                $entityManager->persist($definition);
                $entityManager->flush();

                $this->addFlash('success', 'Сущность создана.');

                return $this->redirectToRoute('app_entity_definition_show', [
                    'domainId' => $domain->getId(),
                    'id' => $definition->getId(),
                ]);
            }
        }

        return $this->render('entity_definition/form.html.twig', $context + [
            'pageTitle' => 'Новая сущность',
            'formTitle' => 'Создание сущности',
            'formDescription' => 'Опишите тип объектов внутри предметной области «' . $domain->getName() . '».',
            'submitLabel' => 'Создать сущность',
            'form' => $form->createView(),
            'domain' => $domain,
        ]);
    }

    #[Route('/{id}', name: 'show', requirements: ['domainId' => '\\d+', 'id' => '\\d+'], methods: ['GET'])]
    public function show(
        string $domainId,
        string $id,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $domain = $this->findDomain($domainId, $context, $entityManager);
        $definition = $this->findDefinition($id, $domain, $entityManager);

        return $this->render('entity_definition/show.html.twig', $context + [
            'pageTitle' => $definition->getName(),
            'domain' => $domain,
            'definition' => $definition,
            'attributes' => $definition->getAttributeDefinitions(),
            'canManage' => $this->canManage($domain, $context),
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['domainId' => '\\d+', 'id' => '\\d+'], methods: ['GET', 'POST'])]
    public function edit(
        string $domainId,
        string $id,
        Request $request,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $domain = $this->findDomain($domainId, $context, $entityManager);
        $this->denyUnlessCanManage($domain, $context);
        $definition = $this->findDefinition($id, $domain, $entityManager);

        $form = $this->createForm(EntityDefinitionType::class, $definition);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $duplicate = $entityManager->getRepository(EntityDefinition::class)->findOneBy([
                'domain' => $domain,
                'name' => $definition->getName(),
            ]);

            if ($duplicate !== null && $duplicate->getId() !== $definition->getId()) {
                $form->get('name')->addError(new FormError('В этой предметной области уже есть сущность с таким названием.'));
            } else {
                $entityManager->flush();
                $this->addFlash('success', 'Изменения сохранены.');

                return $this->redirectToRoute('app_entity_definition_show', [
                    'domainId' => $domain->getId(),
                    'id' => $definition->getId(),
                ]);
            }
        }

        return $this->render('entity_definition/form.html.twig', $context + [
            'pageTitle' => 'Редактирование сущности',
            'formTitle' => 'Редактирование сущности',
            'formDescription' => 'Измените название или описание определения сущности.',
            'submitLabel' => 'Сохранить изменения',
            'form' => $form->createView(),
            'domain' => $domain,
            'definition' => $definition,
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', requirements: ['domainId' => '\\d+', 'id' => '\\d+'], methods: ['POST'])]
    public function delete(
        string $domainId,
        string $id,
        Request $request,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $domain = $this->findDomain($domainId, $context, $entityManager);
        $this->denyUnlessCanManage($domain, $context);
        $definition = $this->findDefinition($id, $domain, $entityManager);

        if (!$this->isCsrfTokenValid('delete-entity-definition-' . $definition->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Недействительный CSRF-токен.');
        }

        if (!$definition->getAttributeDefinitions()->isEmpty()
            || !$definition->getInstances()->isEmpty()
            || !$definition->getFormulas()->isEmpty()) {
            $this->addFlash('error', 'Нельзя удалить сущность, пока у неё есть показатели, экземпляры или формулы. Сначала удалите связанные данные.');

            return $this->redirectToRoute('app_entity_definition_show', [
                'domainId' => $domain->getId(),
                'id' => $definition->getId(),
            ]);
        }

        $entityManager->remove($definition);
        $entityManager->flush();
        $this->addFlash('success', 'Сущность удалена.');

        return $this->redirectToRoute('app_entity_definition_index', [
            'domainId' => $domain->getId(),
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

    private function findDefinition(string $id, Domain $domain, EntityManagerInterface $entityManager): EntityDefinition
    {
        $definition = $entityManager->getRepository(EntityDefinition::class)->findOneBy([
            'id' => $id,
            'domain' => $domain,
        ]);

        if (!$definition instanceof EntityDefinition) {
            throw $this->createNotFoundException('Сущность не найдена.');
        }

        return $definition;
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
}

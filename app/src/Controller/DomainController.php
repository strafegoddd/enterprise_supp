<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Domain;
use App\Form\DomainType;
use App\Service\CurrentOrganizationContext;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/domains', name: 'app_domain_')]
final class DomainController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $organization = $context['organization'];

        if ($organization === null) {
            return $this->render('shared/no_organization.html.twig', $context + [
                'pageTitle' => 'Предметные области',
            ]);
        }

        $domains = $entityManager->getRepository(Domain::class)->findBy(
            ['organization' => $organization],
            ['createdAt' => 'DESC'],
        );

        return $this->render('domain/index.html.twig', $context + [
            'pageTitle' => 'Предметные области',
            'domains' => $domains,
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $organization = $context['organization'];
        $currentUser = $context['currentUser'];

        if ($organization === null || $currentUser === null || $context['membership'] === null) {
            return $this->render('shared/no_organization.html.twig', $context + [
                'pageTitle' => 'Создание предметной области',
            ]);
        }

        $domain = new Domain($organization, $currentUser, '');
        $form = $this->createForm(DomainType::class, $domain);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $duplicate = $entityManager->getRepository(Domain::class)->findOneBy([
                'organization' => $organization,
                'name' => $domain->getName(),
            ]);

            if ($duplicate !== null) {
                $form->get('name')->addError(new FormError('В этой организации уже есть предметная область с таким названием.'));
            } else {
                $entityManager->persist($domain);
                $entityManager->flush();

                $this->addFlash('success', 'Предметная область создана.');

                return $this->redirectToRoute('app_domain_show', ['id' => $domain->getId()]);
            }
        }

        return $this->render('domain/form.html.twig', $context + [
            'pageTitle' => 'Новая предметная область',
            'formTitle' => 'Создание предметной области',
            'formDescription' => 'Определите название и назначение новой области.',
            'submitLabel' => 'Создать область',
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\\d+'], methods: ['GET'])]
    public function show(
        string $id,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $organization = $context['organization'];

        if ($organization === null) {
            return $this->render('shared/no_organization.html.twig', $context + [
                'pageTitle' => 'Предметная область',
            ]);
        }

        $domain = $entityManager->getRepository(Domain::class)->findOneBy([
            'id' => $id,
            'organization' => $organization,
        ]);

        if (!$domain instanceof Domain) {
            throw $this->createNotFoundException('Предметная область не найдена.');
        }

        return $this->render('domain/show.html.twig', $context + [
            'pageTitle' => $domain->getName(),
            'domain' => $domain,
            'canManage' => $this->canManage($domain, $context),
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\\d+'], methods: ['GET', 'POST'])]
    public function edit(
        string $id,
        Request $request,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $organization = $context['organization'];

        if ($organization === null) {
            return $this->render('shared/no_organization.html.twig', $context + [
                'pageTitle' => 'Редактирование предметной области',
            ]);
        }

        $domain = $entityManager->getRepository(Domain::class)->findOneBy([
            'id' => $id,
            'organization' => $organization,
        ]);

        if (!$domain instanceof Domain) {
            throw $this->createNotFoundException('Предметная область не найдена.');
        }

        if (!$this->canManage($domain, $context)) {
            throw $this->createAccessDeniedException('У вас нет прав на редактирование этой области.');
        }

        $form = $this->createForm(DomainType::class, $domain);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $duplicate = $entityManager->getRepository(Domain::class)->findOneBy([
                'organization' => $organization,
                'name' => $domain->getName(),
            ]);

            if ($duplicate !== null && $duplicate->getId() !== $domain->getId()) {
                $form->get('name')->addError(new FormError('В этой организации уже есть предметная область с таким названием.'));
            } else {
                $entityManager->flush();
                $this->addFlash('success', 'Изменения сохранены.');

                return $this->redirectToRoute('app_domain_show', ['id' => $domain->getId()]);
            }
        }

        return $this->render('domain/form.html.twig', $context + [
            'pageTitle' => 'Редактирование предметной области',
            'formTitle' => 'Редактирование области',
            'formDescription' => 'Измените название или описание предметной области.',
            'submitLabel' => 'Сохранить изменения',
            'form' => $form->createView(),
            'domain' => $domain,
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function delete(
        string $id,
        Request $request,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $organization = $context['organization'];

        if ($organization === null) {
            return $this->redirectToRoute('app_domain_index');
        }

        $domain = $entityManager->getRepository(Domain::class)->findOneBy([
            'id' => $id,
            'organization' => $organization,
        ]);

        if (!$domain instanceof Domain) {
            throw $this->createNotFoundException('Предметная область не найдена.');
        }

        if (!$this->canManage($domain, $context)) {
            throw $this->createAccessDeniedException('У вас нет прав на удаление этой области.');
        }

        if (!$this->isCsrfTokenValid('delete-domain-' . $domain->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Недействительный CSRF-токен.');
        }

        if (!$domain->getEntityDefinitions()->isEmpty()) {
            $this->addFlash('error', 'Нельзя удалить область, пока в ней есть определения сущностей. Сначала удалите или перенесите их.');

            return $this->redirectToRoute('app_domain_show', ['id' => $domain->getId()]);
        }

        $entityManager->remove($domain);
        $entityManager->flush();

        $this->addFlash('success', 'Предметная область удалена.');

        return $this->redirectToRoute('app_domain_index');
    }

    private function canManage(Domain $domain, array $context): bool
    {
        $membership = $context['membership'];
        $currentUser = $context['currentUser'];

        if ($membership === null || $currentUser === null) {
            return false;
        }

        return $membership->getRole() === 'ADMIN'
            || $domain->getCreatedBy()->getId() === $currentUser->getId();
    }
}

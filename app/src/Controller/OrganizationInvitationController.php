<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\InvitationData;
use App\Entity\OrganizationInvitation;
use App\Entity\OrganizationMember;
use App\Entity\User;
use App\Form\InvitationType;
use App\Service\CurrentOrganizationContext;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/organization/invitations', name: 'app_organization_invitation_')]
final class OrganizationInvitationController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $organization = $context['organization'];
        $membership = $context['membership'];
        $currentUser = $context['currentUser'];

        if ($organization === null || !$currentUser instanceof User || $membership?->getRole() !== 'ADMIN') {
            throw $this->createAccessDeniedException('Управлять приглашениями может только администратор организации.');
        }

        $data = new InvitationData();
        $form = $this->createForm(InvitationType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $email = strtolower(trim($data->email));
            $existingUser = $entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
            $existingMembership = $existingUser === null ? null : $entityManager->getRepository(OrganizationMember::class)->findOneBy([
                'organization' => $organization,
                'user' => $existingUser,
            ]);

            if ($existingMembership !== null) {
                $form->get('email')->addError(new FormError('Этот пользователь уже состоит в организации.'));
            } else {
                $pending = $entityManager->getRepository(OrganizationInvitation::class)->findBy([
                    'organization' => $organization,
                    'email' => $email,
                    'status' => OrganizationInvitation::STATUS_PENDING,
                ]);
                $activeInvitationExists = false;
                $expiredInvitationsUpdated = false;

                foreach ($pending as $invitation) {
                    if ($invitation->isExpired()) {
                        $invitation->markExpired();
                        $expiredInvitationsUpdated = true;
                    } else {
                        $activeInvitationExists = true;
                    }
                }

                if ($expiredInvitationsUpdated) {
                    $entityManager->flush();
                }

                if ($activeInvitationExists) {
                    $form->get('email')->addError(new FormError('Для этого адреса уже существует действующее приглашение.'));
                } else {
                    $plainToken = bin2hex(random_bytes(32));
                    $expiresAt = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))
                        ->modify(sprintf('+%d days', $data->validityDays));

                    $invitation = new OrganizationInvitation(
                        $organization,
                        $currentUser,
                        $email,
                        hash('sha256', $plainToken),
                        $expiresAt,
                    );

                    $entityManager->persist($invitation);
                    $entityManager->flush();

                    $inviteUrl = $request->getSchemeAndHttpHost() . $this->generateUrl('app_invitation_show', [
                        'token' => $plainToken,
                    ]);

                    $request->getSession()->getFlashBag()->add('invitation_url', $inviteUrl);
                    $this->addFlash('success', 'Приглашение создано. Скопируйте ссылку и отправьте её приглашённому.');

                    return $this->redirectToRoute('app_organization_invitation_index');
                }
            }
        }

        $invitations = $entityManager->getRepository(OrganizationInvitation::class)->findBy(
            ['organization' => $organization],
            ['createdAt' => 'DESC'],
        );
        $expiredInvitationsUpdated = false;
        foreach ($invitations as $invitation) {
            if ($invitation->getStatus() === OrganizationInvitation::STATUS_PENDING && $invitation->isExpired()) {
                $invitation->markExpired();
                $expiredInvitationsUpdated = true;
            }
        }
        if ($expiredInvitationsUpdated) {
            $entityManager->flush();
        }

        return $this->render('organization_invitation/index.html.twig', $context + [
            'pageTitle' => 'Приглашения',
            'form' => $form->createView(),
            'invitations' => $invitations,
        ]);
    }

    #[Route('/{id}/revoke', name: 'revoke', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function revoke(
        string $id,
        Request $request,
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $organization = $context['organization'];

        if ($organization === null || $context['membership']?->getRole() !== 'ADMIN') {
            throw $this->createAccessDeniedException();
        }

        $invitation = $entityManager->getRepository(OrganizationInvitation::class)->findOneBy([
            'id' => $id,
            'organization' => $organization,
        ]);

        if (!$invitation instanceof OrganizationInvitation) {
            throw $this->createNotFoundException('Приглашение не найдено.');
        }

        if (!$this->isCsrfTokenValid('revoke-invitation-' . $invitation->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Недействительный CSRF-токен.');
        }

        $invitation->revoke();
        $entityManager->flush();
        $this->addFlash('success', 'Приглашение отозвано.');

        return $this->redirectToRoute('app_organization_invitation_index');
    }
}

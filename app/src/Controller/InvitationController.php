<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\InvitationRegistrationData;
use App\Entity\OrganizationInvitation;
use App\Entity\OrganizationMember;
use App\Entity\User;
use App\Form\InvitationRegistrationType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class InvitationController extends AbstractController
{
    #[Route('/invitations/{token}', name: 'app_invitation_show', requirements: ['token' => '[a-f0-9]{64}'], methods: ['GET'])]
    public function show(string $token, EntityManagerInterface $entityManager): Response
    {
        $invitation = $this->findInvitation($token, $entityManager);
        if (!$invitation instanceof OrganizationInvitation) {
            throw $this->createNotFoundException('Приглашение не найдено.');
        }

        $this->refreshExpiredStatus($invitation, $entityManager);
        $user = $this->getUser();
        $emailMatches = $user instanceof User
            && strtolower($user->getEmail()) === strtolower($invitation->getEmail());
        $alreadyMember = $emailMatches && $entityManager->getRepository(OrganizationMember::class)->findOneBy([
            'organization' => $invitation->getOrganization(),
            'user' => $user,
        ]) !== null;

        return $this->render('invitation/show.html.twig', [
            'invitation' => $invitation,
            'token' => $token,
            'currentUser' => $user,
            'emailMatches' => $emailMatches,
            'alreadyMember' => $alreadyMember,
            'isPending' => $invitation->getStatus() === OrganizationInvitation::STATUS_PENDING && !$invitation->isExpired(),
        ]);
    }

    #[Route('/invitations/{token}/accept', name: 'app_invitation_accept', requirements: ['token' => '[a-f0-9]{64}'], methods: ['POST'])]
    public function accept(string $token, Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $invitation = $this->findInvitation($token, $entityManager);
        if (!$invitation instanceof OrganizationInvitation) {
            throw $this->createNotFoundException('Приглашение не найдено.');
        }

        $this->refreshExpiredStatus($invitation, $entityManager);
        if ($invitation->getStatus() !== OrganizationInvitation::STATUS_PENDING || $invitation->isExpired()) {
            throw $this->createAccessDeniedException('Приглашение больше не действует.');
        }

        if (strtolower($user->getEmail()) !== strtolower($invitation->getEmail())) {
            throw $this->createAccessDeniedException('Войдите под адресом электронной почты, на который отправлено приглашение.');
        }

        if (!$this->isCsrfTokenValid('accept-invitation-' . $invitation->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Недействительный CSRF-токен.');
        }

        $membership = $entityManager->getRepository(OrganizationMember::class)->findOneBy([
            'organization' => $invitation->getOrganization(),
            'user' => $user,
        ]);

        if ($membership === null) {
            $entityManager->persist(new OrganizationMember($invitation->getOrganization(), $user, 'MEMBER'));
        }

        $invitation->accept($user);
        $entityManager->flush();
        $request->getSession()->set('active_organization_id', (string) $invitation->getOrganization()->getId());

        $this->addFlash('success', $membership === null
            ? 'Вы присоединились к организации.'
            : 'Вы уже состоите в этой организации.');

        return $this->redirectToRoute('app_dashboard');
    }

    #[Route('/invitations/{token}/register', name: 'app_invitation_register', requirements: ['token' => '[a-f0-9]{64}'], methods: ['GET', 'POST'])]
    public function register(
        string $token,
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
    ): Response {
        if ($this->getUser() instanceof User) {
            return $this->redirectToRoute('app_invitation_show', ['token' => $token]);
        }

        $invitation = $this->findInvitation($token, $entityManager);
        if (!$invitation instanceof OrganizationInvitation) {
            throw $this->createNotFoundException('Приглашение не найдено.');
        }

        $this->refreshExpiredStatus($invitation, $entityManager);
        if ($invitation->getStatus() !== OrganizationInvitation::STATUS_PENDING || $invitation->isExpired()) {
            throw $this->createAccessDeniedException('Приглашение больше не действует.');
        }

        $data = new InvitationRegistrationData();
        $form = $this->createForm(InvitationRegistrationType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $existingUser = $entityManager->getRepository(User::class)->findOneBy(['email' => $invitation->getEmail()]);

            if ($existingUser !== null) {
                $form->addError(new FormError('Для этого email уже существует аккаунт. Войдите в него и примите приглашение.'));
            } else {
                $user = new User($invitation->getEmail(), trim($data->fullName));
                $user->setPasswordHash($passwordHasher->hashPassword($user, $data->plainPassword));

                $entityManager->persist($user);
                $entityManager->persist(new OrganizationMember($invitation->getOrganization(), $user, 'MEMBER'));
                $invitation->accept($user);
                $entityManager->flush();

                $request->getSession()->set('active_organization_id', (string) $invitation->getOrganization()->getId());
                $this->addFlash('success', 'Аккаунт создан, приглашение принято. Теперь войдите в систему.');

                return $this->redirectToRoute('app_login');
            }
        }

        return $this->render('invitation/register.html.twig', [
            'form' => $form->createView(),
            'invitation' => $invitation,
        ]);
    }

    private function findInvitation(string $token, EntityManagerInterface $entityManager): ?OrganizationInvitation
    {
        return $entityManager->getRepository(OrganizationInvitation::class)->findOneBy([
            'tokenHash' => hash('sha256', $token),
        ]);
    }

    private function refreshExpiredStatus(OrganizationInvitation $invitation, EntityManagerInterface $entityManager): void
    {
        if ($invitation->getStatus() === OrganizationInvitation::STATUS_PENDING && $invitation->isExpired()) {
            $invitation->markExpired();
            $entityManager->flush();
        }
    }
}

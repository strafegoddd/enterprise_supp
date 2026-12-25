<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\RegistrationData;
use App\Entity\Organization;
use App\Entity\OrganizationMember;
use App\Entity\User;
use App\Form\RegistrationType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
    ): Response {
        if ($this->getUser() instanceof User) {
            return $this->redirectToRoute('app_dashboard');
        }

        $data = new RegistrationData();
        $form = $this->createForm(RegistrationType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $email = strtolower(trim($data->email));
            $existingUser = $entityManager->getRepository(User::class)->findOneBy(['email' => $email]);

            if ($existingUser !== null) {
                $form->get('email')->addError(new FormError('Пользователь с такой почтой уже зарегистрирован.'));
            } else {
                $user = new User($email, trim($data->fullName));
                $user->setPasswordHash($passwordHasher->hashPassword($user, $data->plainPassword));

                $organization = new Organization(trim($data->organizationName), $user);
                $membership = new OrganizationMember($organization, $user, 'ADMIN');

                $entityManager->persist($user);
                $entityManager->persist($organization);
                $entityManager->persist($membership);
                $entityManager->flush();

                $this->addFlash('success', 'Регистрация завершена. Войдите в аккаунт.');

                return $this->redirectToRoute('app_login');
            }
        }

        return $this->render('security/register.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}

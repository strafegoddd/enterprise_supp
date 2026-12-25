<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\User;
use App\Entity\Organization;
use App\Entity\OrganizationMember;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:demo:create-organization',
    description: 'Creates a demo user and organization'
)]
class CreateDemoOrganizationCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {

        $email = 'demo@example.com';

        // Проверяем, не существует ли уже пользователь
        $existingUser = $this->entityManager
            ->getRepository(User::class)
            ->findOneBy(['email' => $email]);

        if ($existingUser !== null) {
            $output->writeln('<comment>Demo user already exists.</comment>');

            return Command::SUCCESS;
        }

        // 1. Создаём пользователя
        $user = new User(
            'demo@example.com',
            'Демо пользователь'
        );

        // Временный хеш пароля для тестовой записи
        $user->setPasswordHash(
            password_hash(
                'TemporaryDemoPassword123!',
                PASSWORD_DEFAULT
            )
        );

        // 2. Создаём организацию
        $organization = new Organization(
            'Тестовая организация',
            $user
        );

        // 3. Добавляем пользователя в организацию
        $membership = new OrganizationMember(
            $organization,
            $user,
            'ADMIN'
        );

        // Сохраняем пользователя и организацию.
        // У Organization настроен cascade persist
        // для участников, поэтому membership сохранится автоматически.
        $this->entityManager->persist($user);
        $this->entityManager->persist($organization);

        // Записываем всё в MySQL
        $this->entityManager->flush();

        $output->writeln('');
        $output->writeln('<info>Successfully created!</info>');
        $output->writeln('User ID: ' . $user->getId());
        $output->writeln('Organization ID: ' . $organization->getId());
        $output->writeln('Membership ID: ' . $membership->getId());
        $output->writeln('Role: ADMIN');

        return Command::SUCCESS;
    }
}
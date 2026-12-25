<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\User;
use App\Entity\Domain;
use App\Entity\Organization;
use App\Entity\Measurement;
use App\Entity\EntityInstance;
use App\Entity\EntityDefinition;
use App\Entity\AttributeDefinition;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:demo:create-model',
    description: 'Creates a demo racing domain with a car and measurements'
)]
class CreateDemoModelCommand extends Command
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

        // 1. Получаем существующего пользователя
        $user = $this->entityManager
            ->getRepository(User::class)
            ->findOneBy(['email' => 'demo@example.com']);

        if (!$user) {
            $output->writeln('<error>Demo user not found.</error>');
            return Command::FAILURE;
        }

        // 2. Получаем существующую организацию
        $organization = $this->entityManager
            ->getRepository(Organization::class)
            ->findOneBy([
                'name' => 'Тестовая организация',
                'createdBy' => $user,
            ]);

        if (!$organization) {
            $output->writeln('<error>Organization not found.</error>');
            return Command::FAILURE;
        }

        // 3. Создаём предметную область
        $domain = $this->entityManager
            ->getRepository(Domain::class)
            ->findOneBy([
                'organization' => $organization,
                'name' => 'Автогонки',
            ]);

        if (!$domain) {
            $domain = new Domain(
                $organization,
                $user,
                'Автогонки',
                'Демонстрационная предметная область'
            );

            $this->entityManager->persist($domain);
        }

        $this->entityManager->flush();

        // 4. Создаём определение сущности
        $entityDefinition = $this->entityManager
            ->getRepository(EntityDefinition::class)
            ->findOneBy([
                'domain' => $domain,
                'name' => 'Машина',
            ]);

        if (!$entityDefinition) {
            $entityDefinition = new EntityDefinition(
                $domain,
                'Машина',
                'Гоночный автомобиль'
            );

            $this->entityManager->persist($entityDefinition);
        }

        // 5. Создаём определения показателей
        $speed = $this->getOrCreateAttribute(
            $entityDefinition,
            'Скорость',
            'speed',
            'км/ч'
        );

        $duration = $this->getOrCreateAttribute(
            $entityDefinition,
            'Время',
            'duration',
            'ч'
        );

        // 6. Создаём экземпляр машины
        $instance = $this->entityManager
            ->getRepository(EntityInstance::class)
            ->findOneBy([
                'entityDefinition' => $entityDefinition,
                'name' => 'Ferrari F1',
            ]);

        if (!$instance) {
            $instance = new EntityInstance(
                $entityDefinition,
                'Ferrari F1',
                'Демонстрационный гоночный автомобиль'
            );

            $this->entityManager->persist($instance);
        }

        // Сохраняем определения, показатели и экземпляр.
        // Для измерений EntityDefinition уже должен иметь ID.
        $this->entityManager->flush();

        // 7. Добавляем измерения
        $speedCreated = $this->createMeasurementIfMissing(
            $instance,
            $speed,
            $user,
            '120.000000'
        );

        $durationCreated = $this->createMeasurementIfMissing(
            $instance,
            $duration,
            $user,
            '2.000000'
        );

        $this->entityManager->flush();

        $output->writeln('');
        $output->writeln('<info>Demo model successfully created!</info>');
        $output->writeln('Domain ID: ' . $domain->getId());
        $output->writeln('Entity ID: ' . $entityDefinition->getId());
        $output->writeln('Instance ID: ' . $instance->getId());
        $output->writeln('Speed ID: ' . $speed->getId());
        $output->writeln('Duration ID: ' . $duration->getId());
        $output->writeln(
            'New measurements: '
            . (int) $speedCreated
            + (int) $durationCreated
        );

        return Command::SUCCESS;
    }

    private function getOrCreateAttribute(
        EntityDefinition $entityDefinition,
        string $name,
        string $code,
        string $unit
    ): AttributeDefinition {

        $attribute = $this->entityManager
            ->getRepository(AttributeDefinition::class)
            ->findOneBy([
                'entityDefinition' => $entityDefinition,
                'code' => $code,
            ]);

        if (!$attribute) {
            $attribute = new AttributeDefinition(
                $entityDefinition,
                $name,
                $code,
                $unit
            );

            $this->entityManager->persist($attribute);
        }

        return $attribute;
    }

    private function createMeasurementIfMissing(
        EntityInstance $instance,
        AttributeDefinition $attribute,
        User $user,
        string $value
    ): bool {

        $existing = $this->entityManager
            ->getRepository(Measurement::class)
            ->findOneBy([
                'entityInstance' => $instance,
                'attributeDefinition' => $attribute,
            ]);

        if ($existing) {
            return false;
        }

        $measurement = new Measurement(
            $instance,
            $attribute,
            $user,
            $value,
            new \DateTimeImmutable(
                'now',
                new \DateTimeZone('UTC')
            )
        );

        $this->entityManager->persist($measurement);

        return true;
    }
}
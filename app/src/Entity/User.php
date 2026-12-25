<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use App\Repository\UserRepository;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
#[ORM\UniqueConstraint(name: 'uq_users_email', columns: ['email'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT, options: ['unsigned' => true])]
    private ?string $id = null;

    #[ORM\Column(length: 180)]
    private string $email;

    #[ORM\Column(name: 'password_hash', length: 255)]
    private string $passwordHash;

    #[ORM\Column(name: 'full_name', length: 150)]
    private string $fullName;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, Organization> */
    #[ORM\OneToMany(mappedBy: 'createdBy', targetEntity: Organization::class)]
    private Collection $organizationsCreated;

    /** @var Collection<int, OrganizationMember> */
    #[ORM\OneToMany(mappedBy: 'user', targetEntity: OrganizationMember::class)]
    private Collection $organizationMemberships;

    /** @var Collection<int, Domain> */
    #[ORM\OneToMany(mappedBy: 'createdBy', targetEntity: Domain::class)]
    private Collection $domainsCreated;

    /** @var Collection<int, Measurement> */
    #[ORM\OneToMany(mappedBy: 'createdBy', targetEntity: Measurement::class)]
    private Collection $measurementsCreated;

    /** @var Collection<int, Formula> */
    #[ORM\OneToMany(mappedBy: 'createdBy', targetEntity: Formula::class)]
    private Collection $formulasCreated;

    /** @var Collection<int, CalculationRun> */
    #[ORM\OneToMany(mappedBy: 'executedBy', targetEntity: CalculationRun::class)]
    private Collection $calculationRunsExecuted;

    public function __construct(string $email = '', string $fullName = '')
    {
        $this->email = $email;
        $this->fullName = $fullName;
        $this->passwordHash = '';
        $this->createdAt = new \DateTimeImmutable();
        $this->organizationsCreated = new ArrayCollection();
        $this->organizationMemberships = new ArrayCollection();
        $this->domainsCreated = new ArrayCollection();
        $this->measurementsCreated = new ArrayCollection();
        $this->formulasCreated = new ArrayCollection();
        $this->calculationRunsExecuted = new ArrayCollection();
    }

    public function getId(): ?string { return $this->id; }
    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): self { $this->email = $email; return $this; }
    public function getUserIdentifier(): string { return $this->email; }
    public function getPassword(): ?string { return $this->passwordHash; }
    public function setPasswordHash(string $hash): self { $this->passwordHash = $hash; return $this; }
    public function getPasswordHash(): string { return $this->passwordHash; }
    public function getFullName(): string { return $this->fullName; }
    public function setFullName(string $fullName): self { $this->fullName = $fullName; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getRoles(): array { return ['ROLE_USER']; }
    public function eraseCredentials(): void {}

    /** @return Collection<int, OrganizationMember> */
    public function getOrganizationMemberships(): Collection { return $this->organizationMemberships; }
}

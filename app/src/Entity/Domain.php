<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'domains')]
#[ORM\UniqueConstraint(name: 'uq_domains_org_name', columns: ['organization_id', 'name'])]
#[ORM\Index(name: 'idx_domains_creator', columns: ['created_by_user_id'])]
class Domain
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT, options: ['unsigned' => true])]
    private ?string $id = null;

    #[ORM\ManyToOne(targetEntity: Organization::class, inversedBy: 'domains')]
    #[ORM\JoinColumn(name: 'organization_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private Organization $organization;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'domainsCreated')]
    #[ORM\JoinColumn(name: 'created_by_user_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private User $createdBy;

    #[ORM\Column(length: 150)]
    private string $name;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, EntityDefinition> */
    #[ORM\OneToMany(mappedBy: 'domain', targetEntity: EntityDefinition::class)]
    private Collection $entityDefinitions;

    public function __construct(Organization $organization, User $createdBy, string $name, ?string $description = null)
    {
        $this->organization = $organization;
        $this->createdBy = $createdBy;
        $this->name = $name;
        $this->description = $description;
        $this->createdAt = new \DateTimeImmutable();
        $this->entityDefinitions = new ArrayCollection();
        $organization->getDomains()->add($this);
    }

    public function getId(): ?string { return $this->id; }
    public function getOrganization(): Organization { return $this->organization; }
    public function getCreatedBy(): User { return $this->createdBy; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): self { $this->description = $description; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    /** @return Collection<int, EntityDefinition> */
    public function getEntityDefinitions(): Collection { return $this->entityDefinitions; }
}

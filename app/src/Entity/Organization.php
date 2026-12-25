<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'organizations')]
#[ORM\Index(name: 'idx_organizations_creator', columns: ['created_by_user_id'])]
class Organization
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT, options: ['unsigned' => true])]
    private ?string $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'organizationsCreated')]
    #[ORM\JoinColumn(name: 'created_by_user_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private User $createdBy;

    #[ORM\Column(length: 150)]
    private string $name;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, OrganizationMember> */
    #[ORM\OneToMany(mappedBy: 'organization', targetEntity: OrganizationMember::class, cascade: ['persist'])]
    private Collection $members;

    /** @var Collection<int, Domain> */
    #[ORM\OneToMany(mappedBy: 'organization', targetEntity: Domain::class)]
    private Collection $domains;

    public function __construct(string $name, User $createdBy)
    {
        $this->name = $name;
        $this->createdBy = $createdBy;
        $this->createdAt = new \DateTimeImmutable();
        $this->members = new ArrayCollection();
        $this->domains = new ArrayCollection();
    }

    public function getId(): ?string { return $this->id; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    public function getCreatedBy(): User { return $this->createdBy; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    /** @return Collection<int, OrganizationMember> */
    public function getMembers(): Collection { return $this->members; }
    /** @return Collection<int, Domain> */
    public function getDomains(): Collection { return $this->domains; }
}

<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'organization_members')]
#[ORM\UniqueConstraint(name: 'uq_org_members_org_user', columns: ['organization_id', 'user_id'])]
#[ORM\Index(name: 'idx_org_members_user', columns: ['user_id'])]
class OrganizationMember
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT, options: ['unsigned' => true])]
    private ?string $id = null;

    #[ORM\ManyToOne(targetEntity: Organization::class, inversedBy: 'members')]
    #[ORM\JoinColumn(name: 'organization_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Organization $organization;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'organizationMemberships')]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(length: 20, options: ['default' => 'MEMBER'])]
    private string $role = 'MEMBER';

    #[ORM\Column(name: 'joined_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $joinedAt;

    public function __construct(Organization $organization, User $user, string $role = 'MEMBER')
    {
        $this->organization = $organization;
        $this->user = $user;
        $this->setRole($role);
        $this->joinedAt = new \DateTimeImmutable();
        $organization->getMembers()->add($this);
        $user->getOrganizationMemberships()->add($this);
    }

    public function getId(): ?string { return $this->id; }
    public function getOrganization(): Organization { return $this->organization; }
    public function getUser(): User { return $this->user; }
    public function getRole(): string { return $this->role; }
    public function setRole(string $role): self
    {
        if (!in_array($role, ['ADMIN', 'MEMBER'], true)) { throw new \InvalidArgumentException('Role must be ADMIN or MEMBER.'); }
        $this->role = $role;
        return $this;
    }
    public function getJoinedAt(): \DateTimeImmutable { return $this->joinedAt; }
}

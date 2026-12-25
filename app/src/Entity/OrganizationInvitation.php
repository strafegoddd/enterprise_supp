<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'organization_invitations')]
#[ORM\UniqueConstraint(name: 'uq_org_invitations_token_hash', columns: ['token_hash'])]
#[ORM\Index(name: 'idx_org_invitations_org_status', columns: ['organization_id', 'status', 'created_at'])]
#[ORM\Index(name: 'idx_org_invitations_email_status', columns: ['email', 'status'])]
#[ORM\Index(name: 'idx_org_invitations_inviter', columns: ['invited_by_user_id'])]
class OrganizationInvitation
{
    public const STATUS_PENDING = 'PENDING';
    public const STATUS_ACCEPTED = 'ACCEPTED';
    public const STATUS_REVOKED = 'REVOKED';
    public const STATUS_EXPIRED = 'EXPIRED';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT, options: ['unsigned' => true])]
    private ?string $id = null;

    #[ORM\ManyToOne(targetEntity: Organization::class)]
    #[ORM\JoinColumn(name: 'organization_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Organization $organization;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'invited_by_user_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private User $invitedBy;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'accepted_by_user_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?User $acceptedBy = null;

    #[ORM\Column(length: 180)]
    private string $email;

    #[ORM\Column(name: 'token_hash', length: 64)]
    private string $tokenHash;

    #[ORM\Column(length: 20, options: ['default' => 'MEMBER'])]
    private string $role = 'MEMBER';

    #[ORM\Column(length: 20, options: ['default' => 'PENDING'])]
    private string $status = self::STATUS_PENDING;

    #[ORM\Column(name: 'expires_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $expiresAt;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'accepted_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $acceptedAt = null;

    #[ORM\Column(name: 'revoked_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $revokedAt = null;

    public function __construct(
        Organization $organization,
        User $invitedBy,
        string $email,
        string $tokenHash,
        \DateTimeImmutable $expiresAt,
    ) {
        $this->organization = $organization;
        $this->invitedBy = $invitedBy;
        $this->email = strtolower(trim($email));
        $this->tokenHash = $tokenHash;
        $this->expiresAt = $expiresAt;
        $this->createdAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function getId(): ?string { return $this->id; }
    public function getOrganization(): Organization { return $this->organization; }
    public function getInvitedBy(): User { return $this->invitedBy; }
    public function getAcceptedBy(): ?User { return $this->acceptedBy; }
    public function getEmail(): string { return $this->email; }
    public function getTokenHash(): string { return $this->tokenHash; }
    public function getRole(): string { return $this->role; }
    public function getStatus(): string { return $this->status; }
    public function getExpiresAt(): \DateTimeImmutable { return $this->expiresAt; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getAcceptedAt(): ?\DateTimeImmutable { return $this->acceptedAt; }
    public function getRevokedAt(): ?\DateTimeImmutable { return $this->revokedAt; }

    public function isExpired(?\DateTimeImmutable $now = null): bool
    {
        $now ??= new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        return $this->expiresAt <= $now;
    }

    public function markExpired(): self
    {
        if ($this->status === self::STATUS_PENDING) {
            $this->status = self::STATUS_EXPIRED;
        }

        return $this;
    }

    public function accept(User $user): self
    {
        if ($this->status !== self::STATUS_PENDING || $this->isExpired()) {
            throw new \LogicException('Invitation is no longer available.');
        }

        $this->status = self::STATUS_ACCEPTED;
        $this->acceptedBy = $user;
        $this->acceptedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        return $this;
    }

    public function revoke(): self
    {
        if ($this->status === self::STATUS_PENDING) {
            $this->status = self::STATUS_REVOKED;
            $this->revokedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        }

        return $this;
    }
}

<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'measurements')]
#[ORM\Index(name: 'idx_measurements_latest', columns: ['entity_instance_id', 'attribute_definition_id', 'measured_at', 'id'])]
#[ORM\Index(name: 'idx_measurements_instance_type', columns: ['entity_instance_id', 'entity_definition_id'])]
#[ORM\Index(name: 'idx_measurements_attribute_type', columns: ['attribute_definition_id', 'entity_definition_id'])]
#[ORM\Index(name: 'idx_measurements_creator', columns: ['created_by_user_id'])]
class Measurement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT, options: ['unsigned' => true])]
    private ?string $id = null;

    #[ORM\ManyToOne(targetEntity: EntityInstance::class, inversedBy: 'measurements')]
    #[ORM\JoinColumn(name: 'entity_instance_id', referencedColumnName: 'id', nullable: false)]
    private EntityInstance $entityInstance;

    #[ORM\ManyToOne(targetEntity: AttributeDefinition::class, inversedBy: 'measurements')]
    #[ORM\JoinColumn(name: 'attribute_definition_id', referencedColumnName: 'id', nullable: false)]
    private AttributeDefinition $attributeDefinition;

    #[ORM\Column(name: 'entity_definition_id', type: Types::BIGINT, options: ['unsigned' => true])]
    private string $entityDefinitionId;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'measurementsCreated')]
    #[ORM\JoinColumn(name: 'created_by_user_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private User $createdBy;

    #[ORM\Column(name: 'numeric_value', type: Types::DECIMAL, precision: 20, scale: 6)]
    private string $numericValue;

    #[ORM\Column(name: 'measured_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $measuredAt;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(EntityInstance $entityInstance, AttributeDefinition $attributeDefinition, User $createdBy, string $numericValue, ?\DateTimeImmutable $measuredAt = null)
    {
        if ($entityInstance->getEntityDefinition() !== $attributeDefinition->getEntityDefinition()) {
            throw new \InvalidArgumentException('Measurement attribute must belong to the instance entity definition.');
        }
        $this->entityInstance = $entityInstance;
        $this->attributeDefinition = $attributeDefinition;
        $this->entityDefinitionId = (string) $entityInstance->getEntityDefinition()->getId();
        $this->createdBy = $createdBy;
        $this->numericValue = $numericValue;
        $this->measuredAt = $measuredAt ?? new \DateTimeImmutable();
        $this->createdAt = new \DateTimeImmutable();
        $entityInstance->getMeasurements()->add($this);
        $attributeDefinition->getMeasurements()->add($this);
    }

    public function getId(): ?string { return $this->id; }
    public function getEntityInstance(): EntityInstance { return $this->entityInstance; }
    public function getAttributeDefinition(): AttributeDefinition { return $this->attributeDefinition; }
    public function getCreatedBy(): User { return $this->createdBy; }
    public function getNumericValue(): string { return $this->numericValue; }
    public function setNumericValue(string $numericValue): self { $this->numericValue = $numericValue; return $this; }
    public function getMeasuredAt(): \DateTimeImmutable { return $this->measuredAt; }
    public function setMeasuredAt(\DateTimeImmutable $measuredAt): self { $this->measuredAt = $measuredAt; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}

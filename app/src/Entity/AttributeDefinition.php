<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'attribute_definitions')]
#[ORM\UniqueConstraint(name: 'uq_attr_defs_entity_name', columns: ['entity_definition_id', 'name'])]
#[ORM\UniqueConstraint(name: 'uq_attr_defs_entity_code', columns: ['entity_definition_id', 'code'])]
#[ORM\UniqueConstraint(name: 'uq_attr_defs_id_entity', columns: ['id', 'entity_definition_id'])]
class AttributeDefinition
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT, options: ['unsigned' => true])]
    private ?string $id = null;

    #[ORM\ManyToOne(targetEntity: EntityDefinition::class, inversedBy: 'attributeDefinitions')]
    #[ORM\JoinColumn(name: 'entity_definition_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private EntityDefinition $entityDefinition;

    #[ORM\Column(length: 150)]
    private string $name;

    #[ORM\Column(length: 64)]
    private string $code;

    #[ORM\Column(name: 'data_type', length: 20, options: ['default' => 'NUMBER'])]
    private string $dataType = 'NUMBER';

    #[ORM\Column(length: 32, nullable: true)]
    private ?string $unit = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, Measurement> */
    #[ORM\OneToMany(mappedBy: 'attributeDefinition', targetEntity: Measurement::class)]
    private Collection $measurements;

    /** @var Collection<int, FormulaInput> */
    #[ORM\OneToMany(mappedBy: 'attributeDefinition', targetEntity: FormulaInput::class)]
    private Collection $formulaInputs;

    public function __construct(EntityDefinition $entityDefinition, string $name, string $code, ?string $unit = null)
    {
        $this->entityDefinition = $entityDefinition;
        $this->name = $name;
        $this->code = $code;
        $this->unit = $unit;
        $this->createdAt = new \DateTimeImmutable();
        $this->measurements = new ArrayCollection();
        $this->formulaInputs = new ArrayCollection();
        $entityDefinition->getAttributeDefinitions()->add($this);
    }

    public function getId(): ?string { return $this->id; }
    public function getEntityDefinition(): EntityDefinition { return $this->entityDefinition; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    public function getCode(): string { return $this->code; }
    public function setCode(string $code): self { $this->code = $code; return $this; }
    public function getDataType(): string { return $this->dataType; }
    public function getUnit(): ?string { return $this->unit; }
    public function setUnit(?string $unit): self { $this->unit = $unit; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    /** @return Collection<int, Measurement> */
    public function getMeasurements(): Collection { return $this->measurements; }
    /** @return Collection<int, FormulaInput> */
    public function getFormulaInputs(): Collection { return $this->formulaInputs; }
}

<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'entity_instances')]
#[ORM\UniqueConstraint(name: 'uq_entity_instances_type_name', columns: ['entity_definition_id', 'name'])]
#[ORM\UniqueConstraint(name: 'uq_entity_instances_id_type', columns: ['id', 'entity_definition_id'])]
class EntityInstance
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT, options: ['unsigned' => true])]
    private ?string $id = null;

    #[ORM\ManyToOne(targetEntity: EntityDefinition::class, inversedBy: 'instances')]
    #[ORM\JoinColumn(name: 'entity_definition_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private EntityDefinition $entityDefinition;

    #[ORM\Column(length: 150)]
    private string $name;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, Measurement> */
    #[ORM\OneToMany(mappedBy: 'entityInstance', targetEntity: Measurement::class)]
    private Collection $measurements;

    /** @var Collection<int, CalculationRun> */
    #[ORM\OneToMany(mappedBy: 'entityInstance', targetEntity: CalculationRun::class)]
    private Collection $calculationRuns;

    public function __construct(EntityDefinition $entityDefinition, string $name, ?string $description = null)
    {
        $this->entityDefinition = $entityDefinition;
        $this->name = $name;
        $this->description = $description;
        $this->createdAt = new \DateTimeImmutable();
        $this->measurements = new ArrayCollection();
        $this->calculationRuns = new ArrayCollection();
        $entityDefinition->getInstances()->add($this);
    }

    public function getId(): ?string { return $this->id; }
    public function getEntityDefinition(): EntityDefinition { return $this->entityDefinition; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): self { $this->description = $description; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    /** @return Collection<int, Measurement> */
    public function getMeasurements(): Collection { return $this->measurements; }
    /** @return Collection<int, CalculationRun> */
    public function getCalculationRuns(): Collection { return $this->calculationRuns; }
}

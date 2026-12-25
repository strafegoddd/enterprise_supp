<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'formulas')]
#[ORM\UniqueConstraint(name: 'uq_formulas_type_name', columns: ['entity_definition_id', 'name'])]
#[ORM\UniqueConstraint(name: 'uq_formulas_id_type', columns: ['id', 'entity_definition_id'])]
#[ORM\Index(name: 'idx_formulas_creator', columns: ['created_by_user_id'])]
class Formula
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT, options: ['unsigned' => true])]
    private ?string $id = null;

    #[ORM\ManyToOne(targetEntity: EntityDefinition::class, inversedBy: 'formulas')]
    #[ORM\JoinColumn(name: 'entity_definition_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private EntityDefinition $entityDefinition;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'formulasCreated')]
    #[ORM\JoinColumn(name: 'created_by_user_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private User $createdBy;

    #[ORM\Column(length: 150)]
    private string $name;

    #[ORM\Column(type: Types::TEXT)]
    private string $expression;

    #[ORM\Column(name: 'result_unit', length: 32, nullable: true)]
    private ?string $resultUnit = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, FormulaInput> */
    #[ORM\OneToMany(mappedBy: 'formula', targetEntity: FormulaInput::class)]
    private Collection $inputs;

    /** @var Collection<int, CalculationRun> */
    #[ORM\OneToMany(mappedBy: 'formula', targetEntity: CalculationRun::class)]
    private Collection $calculationRuns;

    public function __construct(EntityDefinition $entityDefinition, User $createdBy, string $name, string $expression, ?string $resultUnit = null)
    {
        $this->entityDefinition = $entityDefinition;
        $this->createdBy = $createdBy;
        $this->name = $name;
        $this->expression = $expression;
        $this->resultUnit = $resultUnit;
        $this->createdAt = new \DateTimeImmutable();
        $this->inputs = new ArrayCollection();
        $this->calculationRuns = new ArrayCollection();
        $entityDefinition->getFormulas()->add($this);
    }

    public function getId(): ?string { return $this->id; }
    public function getEntityDefinition(): EntityDefinition { return $this->entityDefinition; }
    public function getCreatedBy(): User { return $this->createdBy; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    public function getExpression(): string { return $this->expression; }
    public function setExpression(string $expression): self { $this->expression = $expression; return $this; }
    public function getResultUnit(): ?string { return $this->resultUnit; }
    public function setResultUnit(?string $resultUnit): self
    {
        $this->resultUnit = $resultUnit;
        return $this;
    }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    /** @return Collection<int, FormulaInput> */
    public function getInputs(): Collection { return $this->inputs; }
    /** @return Collection<int, CalculationRun> */
    public function getCalculationRuns(): Collection { return $this->calculationRuns; }
}

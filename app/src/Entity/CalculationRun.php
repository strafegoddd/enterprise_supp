<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'calculation_runs', indexes: [
    new ORM\Index(name: 'idx_calculation_runs_instance_date', columns: ['entity_instance_id', 'calculated_at']),
    new ORM\Index(name: 'idx_calculation_runs_formula_date', columns: ['formula_id', 'calculated_at']),
    new ORM\Index(name: 'idx_calculation_runs_executor', columns: ['executed_by_user_id']),
    new ORM\Index(name: 'idx_calculation_runs_formula_type', columns: ['formula_id', 'entity_definition_id']),
    new ORM\Index(name: 'idx_calculation_runs_instance_type', columns: ['entity_instance_id', 'entity_definition_id']),
])]
class CalculationRun
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT, options: ['unsigned' => true])]
    private ?string $id = null;

    #[ORM\ManyToOne(targetEntity: Formula::class, inversedBy: 'calculationRuns')]
    #[ORM\JoinColumn(name: 'formula_id', referencedColumnName: 'id', nullable: false)]
    private Formula $formula;

    #[ORM\ManyToOne(targetEntity: EntityInstance::class, inversedBy: 'calculationRuns')]
    #[ORM\JoinColumn(name: 'entity_instance_id', referencedColumnName: 'id', nullable: true)]
    private ?EntityInstance $entityInstance = null;

    #[ORM\Column(name: 'entity_definition_id', type: Types::BIGINT, options: ['unsigned' => true])]
    private string $entityDefinitionId;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'calculationRunsExecuted')]
    #[ORM\JoinColumn(name: 'executed_by_user_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private User $executedBy;

    #[ORM\Column(name: 'expression_snapshot', type: Types::TEXT)]
    private string $expressionSnapshot;

    #[ORM\Column(name: 'inputs_snapshot', type: Types::JSON)]
    private array $inputsSnapshot;

    #[ORM\Column(name: 'result_value', type: Types::DECIMAL, precision: 30, scale: 10, nullable: true)]
    private ?string $resultValue = null;

    #[ORM\Column(length: 20)]
    private string $status;

    #[ORM\Column(name: 'error_message', type: Types::TEXT, nullable: true)]
    private ?string $errorMessage = null;

    #[ORM\Column(name: 'calculated_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $calculatedAt;

    public function __construct(Formula $formula, ?EntityInstance $entityInstance, User $executedBy, string $expressionSnapshot, array $inputsSnapshot)
    {
        if ($entityInstance !== null && $formula->getEntityDefinition() !== $entityInstance->getEntityDefinition()) {
            throw new \InvalidArgumentException('Formula and instance must have the same entity definition.');
        }

        $this->formula = $formula;
        $this->entityInstance = $entityInstance;
        $this->entityDefinitionId = (string) $formula->getEntityDefinition()->getId();
        $this->executedBy = $executedBy;
        $this->expressionSnapshot = $expressionSnapshot;
        $this->inputsSnapshot = $inputsSnapshot;
        $this->calculatedAt = new \DateTimeImmutable();
        $this->status = 'ERROR';
        $this->errorMessage = 'Calculation result has not been set yet.';
        $formula->getCalculationRuns()->add($this);

        if ($entityInstance !== null) {
            $entityInstance->getCalculationRuns()->add($this);
        }
    }

    public function markSuccess(string $result): self
    {
        $this->resultValue = $result;
        $this->status = 'SUCCESS';
        $this->errorMessage = null;
        return $this;
    }

    public function markError(string $message): self
    {
        $this->resultValue = null;
        $this->status = 'ERROR';
        $this->errorMessage = $message;
        return $this;
    }

    public function getId(): ?string { return $this->id; }
    public function getFormula(): Formula { return $this->formula; }
    public function getEntityInstance(): ?EntityInstance { return $this->entityInstance; }
    public function getResultValue(): ?string { return $this->resultValue; }
    public function getStatus(): string { return $this->status; }
    public function getErrorMessage(): ?string { return $this->errorMessage; }
    public function getCalculatedAt(): \DateTimeImmutable { return $this->calculatedAt; }
    public function getExpressionSnapshot(): string { return $this->expressionSnapshot; }
    public function getInputsSnapshot(): array { return $this->inputsSnapshot; }
}

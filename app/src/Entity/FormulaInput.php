<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'formula_inputs')]
#[ORM\UniqueConstraint(name: 'uq_formula_inputs_variable', columns: ['formula_id', 'variable_name'])]
#[ORM\UniqueConstraint(name: 'uq_formula_inputs_attribute', columns: ['formula_id', 'attribute_definition_id'])]
#[ORM\Index(name: 'idx_formula_inputs_attribute_type', columns: ['attribute_definition_id', 'entity_definition_id'])]
class FormulaInput
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT, options: ['unsigned' => true])]
    private ?string $id = null;

    #[ORM\ManyToOne(targetEntity: Formula::class, inversedBy: 'inputs')]
    #[ORM\JoinColumn(name: 'formula_id', referencedColumnName: 'id', nullable: false)]
    private Formula $formula;

    #[ORM\ManyToOne(targetEntity: AttributeDefinition::class, inversedBy: 'formulaInputs')]
    #[ORM\JoinColumn(name: 'attribute_definition_id', referencedColumnName: 'id', nullable: false)]
    private AttributeDefinition $attributeDefinition;

    #[ORM\Column(name: 'entity_definition_id', type: Types::BIGINT, options: ['unsigned' => true])]
    private string $sourceEntityDefinitionId;

    #[ORM\Column(name: 'variable_name', length: 64)]
    private string $variableName;

    public function __construct(Formula $formula, AttributeDefinition $attributeDefinition, string $variableName)
    {
        $formulaDomainId = (string) $formula->getEntityDefinition()->getDomain()->getId();
        $attributeDomainId = (string) $attributeDefinition->getEntityDefinition()->getDomain()->getId();

        if ($formulaDomainId !== $attributeDomainId) {
            throw new \InvalidArgumentException('Входной показатель должен находиться в той же предметной области, что и формула.');
        }

        if ($attributeDefinition->getDataType() !== 'NUMBER') {
            throw new \InvalidArgumentException('Для формул разрешены только числовые показатели.');
        }

        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $variableName)) {
            throw new \InvalidArgumentException('Недопустимое имя переменной.');
        }

        $this->formula = $formula;
        $this->attributeDefinition = $attributeDefinition;
        $this->sourceEntityDefinitionId = (string) $attributeDefinition->getEntityDefinition()->getId();
        $this->variableName = $variableName;

        $formula->getInputs()->add($this);
        $attributeDefinition->getFormulaInputs()->add($this);
    }

    public function getId(): ?string { return $this->id; }
    public function getFormula(): Formula { return $this->formula; }
    public function getAttributeDefinition(): AttributeDefinition { return $this->attributeDefinition; }
    public function getSourceEntityDefinitionId(): string { return $this->sourceEntityDefinitionId; }
    public function getVariableName(): string { return $this->variableName; }
}

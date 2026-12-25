<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'entity_definitions')]
#[ORM\UniqueConstraint(name: 'uq_entity_defs_domain_name', columns: ['domain_id', 'name'])]
#[ORM\UniqueConstraint(name: 'uq_entity_defs_id_domain', columns: ['id', 'domain_id'])]
class EntityDefinition
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT, options: ['unsigned' => true])]
    private ?string $id = null;

    #[ORM\ManyToOne(targetEntity: Domain::class, inversedBy: 'entityDefinitions')]
    #[ORM\JoinColumn(name: 'domain_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private Domain $domain;

    #[ORM\Column(length: 150)]
    private string $name;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, AttributeDefinition> */
    #[ORM\OneToMany(mappedBy: 'entityDefinition', targetEntity: AttributeDefinition::class)]
    private Collection $attributeDefinitions;

    /** @var Collection<int, EntityInstance> */
    #[ORM\OneToMany(mappedBy: 'entityDefinition', targetEntity: EntityInstance::class)]
    private Collection $instances;

    /** @var Collection<int, Formula> */
    #[ORM\OneToMany(mappedBy: 'entityDefinition', targetEntity: Formula::class)]
    private Collection $formulas;

    public function __construct(Domain $domain, string $name, ?string $description = null)
    {
        $this->domain = $domain;
        $this->name = $name;
        $this->description = $description;
        $this->createdAt = new \DateTimeImmutable();
        $this->attributeDefinitions = new ArrayCollection();
        $this->instances = new ArrayCollection();
        $this->formulas = new ArrayCollection();
        $domain->getEntityDefinitions()->add($this);
    }

    public function getId(): ?string { return $this->id; }
    public function getDomain(): Domain { return $this->domain; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): self { $this->description = $description; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    /** @return Collection<int, AttributeDefinition> */
    public function getAttributeDefinitions(): Collection { return $this->attributeDefinitions; }
    /** @return Collection<int, EntityInstance> */
    public function getInstances(): Collection { return $this->instances; }
    /** @return Collection<int, Formula> */
    public function getFormulas(): Collection { return $this->formulas; }
}

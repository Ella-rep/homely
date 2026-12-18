<?php

namespace App\Entity;

use App\Repository\ShoppingSuggestionRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/**
 * Historique des articles déjà ajoutés par le foyer : alimente les suggestions
 * et mémorise le rayon habituel. Survit à « Vider les cochés ».
 */
#[ORM\Entity(repositoryClass: ShoppingSuggestionRepository::class)]
#[ORM\Table(name: 'shopping_suggestion')]
#[ORM\UniqueConstraint(name: 'UNIQ_SHOPPING_SUGGESTION_FOYER_KEY', columns: ['foyer_id', 'label_key'])]
class ShoppingSuggestion
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Foyer::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Foyer $foyer = null;

    #[ORM\Column(length: 120)]
    private string $label = '';

    #[ORM\Column(length: 120)]
    private string $labelKey = '';

    #[ORM\Column(length: 40)]
    private string $category = 'Autre';

    /** Emoji choisi par l'utilisateur ; null = icône automatique (mot-clé, sinon rayon). */
    #[ORM\Column(length: 16, nullable: true)]
    private ?string $icon = null;

    #[ORM\Column]
    private int $useCount = 0;

    #[ORM\Column]
    private DateTimeImmutable $lastUsedAt;

    public function __construct()
    {
        $this->lastUsedAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFoyer(): ?Foyer
    {
        return $this->foyer;
    }

    public function setFoyer(Foyer $foyer): static
    {
        $this->foyer = $foyer;

        return $this;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function setLabel(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function getLabelKey(): string
    {
        return $this->labelKey;
    }

    public function setLabelKey(string $labelKey): static
    {
        $this->labelKey = $labelKey;

        return $this;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function setIcon(?string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function setCategory(string $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getUseCount(): int
    {
        return $this->useCount;
    }

    public function touch(): static
    {
        ++$this->useCount;
        $this->lastUsedAt = new DateTimeImmutable();

        return $this;
    }

    public function getLastUsedAt(): DateTimeImmutable
    {
        return $this->lastUsedAt;
    }
}

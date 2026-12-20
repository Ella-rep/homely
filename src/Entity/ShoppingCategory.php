<?php

namespace App\Entity;

use App\Repository\ShoppingCategoryRepository;
use Doctrine\ORM\Mapping as ORM;

/** Rayon de la liste de courses, propre à un foyer (défauts créés au premier accès, puis libres). */
#[ORM\Entity(repositoryClass: ShoppingCategoryRepository::class)]
#[ORM\Table(name: 'shopping_category')]
#[ORM\UniqueConstraint(name: 'UNIQ_SHOPPING_CATEGORY_FOYER_LABEL', columns: ['foyer_id', 'label'])]
class ShoppingCategory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Foyer::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Foyer $foyer = null;

    #[ORM\Column(length: 40)]
    private string $label = '';

    #[ORM\Column]
    private int $position = 0;

    /** Teinte oklch (0-359) choisie par l'utilisateur ; null = teinte par défaut. */
    #[ORM\Column(nullable: true)]
    private ?int $hue = null;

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

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }

    public function getHue(): ?int
    {
        return $this->hue;
    }

    public function setHue(?int $hue): static
    {
        $this->hue = $hue;

        return $this;
    }
}

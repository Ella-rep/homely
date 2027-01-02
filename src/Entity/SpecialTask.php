<?php

namespace App\Entity;

use App\Repository\SpecialTaskRepository;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Tâche ponctuelle / non régulière du foyer (ex : jeter les encombrants, trier la bibliothèque).
 * Hors catalogue, sans pièce et sans récurrence : une fois faite (doneAt), elle est archivée.
 */
#[ORM\Entity(repositoryClass: SpecialTaskRepository::class)]
#[ORM\Table(name: 'special_task')]
class SpecialTask
{
    public const SOON_DAYS = 7;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Foyer::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Foyer $foyer = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private string $label = '';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $dueDate = null;

    #[ORM\Column(type: Types::SMALLINT, options: ['default' => 1])]
    private int $points = 1;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $doneAt = null;

    #[ORM\Column]
    private DateTimeImmutable $createdAt;

    /** @var Collection<int, SpecialTaskLog> */
    #[ORM\OneToMany(mappedBy: 'specialTask', targetEntity: SpecialTaskLog::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['doneAt' => 'DESC'])]
    private Collection $logs;

    public function __construct()
    {
        $this->logs = new ArrayCollection();
        $this->createdAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFoyer(): ?Foyer
    {
        return $this->foyer;
    }

    public function setFoyer(?Foyer $foyer): static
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

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): static
    {
        $this->notes = $notes;

        return $this;
    }

    public function getDueDate(): ?DateTimeImmutable
    {
        return $this->dueDate;
    }

    public function setDueDate(?DateTimeImmutable $dueDate): static
    {
        $this->dueDate = $dueDate;

        return $this;
    }

    public function getPoints(): int
    {
        return $this->points;
    }

    public function setPoints(int $points): static
    {
        $this->points = $points;

        return $this;
    }

    public function getDoneAt(): ?DateTimeImmutable
    {
        return $this->doneAt;
    }

    public function setDoneAt(?DateTimeImmutable $doneAt): static
    {
        $this->doneAt = $doneAt;

        return $this;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** @return Collection<int, SpecialTaskLog> */
    public function getLogs(): Collection
    {
        return $this->logs;
    }

    public function addLog(SpecialTaskLog $log): static
    {
        if (!$this->logs->contains($log)) {
            $this->logs->add($log);
            $log->setSpecialTask($this);
        }

        return $this;
    }

    public function isDone(): bool
    {
        return $this->doneAt !== null;
    }

    /** Jours avant l'échéance (négatif = en retard) ; null sans échéance. */
    public function daysUntilDue(): ?int
    {
        if ($this->dueDate === null) {
            return null;
        }

        $today = new DateTimeImmutable('today');

        return (int) $today->diff($this->dueDate->setTime(0, 0))->format('%r%a');
    }

    /** overdue | due_soon | clean (mêmes valeurs que les tâches de pièce, pour réutiliser le style). */
    public function getStatus(): string
    {
        $days = $this->daysUntilDue();

        return match (true) {
            $days === null => 'clean',
            $days < 0 => 'overdue',
            $days <= self::SOON_DAYS => 'due_soon',
            default => 'clean',
        };
    }

    public function getDueLabel(): string
    {
        $days = $this->daysUntilDue();

        return match (true) {
            $days === null => 'Sans échéance',
            $days < 0 => sprintf('En retard de %d jour%s', -$days, $days < -1 ? 's' : ''),
            $days === 0 => "Pour aujourd'hui",
            $days === 1 => 'Pour demain',
            default => sprintf('Dans %d jours', $days),
        };
    }
}

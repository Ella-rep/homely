<?php

namespace App\Entity;

use App\Repository\SpecialTaskLogRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/** Historique des réalisations d'une tâche ponctuelle (supprimé en cascade avec elle). */
#[ORM\Entity(repositoryClass: SpecialTaskLogRepository::class)]
#[ORM\Table(name: 'special_task_log')]
class SpecialTaskLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: SpecialTask::class, inversedBy: 'logs')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?SpecialTask $specialTask = null;

    #[ORM\Column]
    private DateTimeImmutable $doneAt;

    /** Utilisateur ayant cliqué sur « fait » (NULL si compte supprimé). */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'done_by', nullable: true, onDelete: 'SET NULL')]
    private ?User $doneBy = null;

    public function __construct()
    {
        $this->doneAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSpecialTask(): ?SpecialTask
    {
        return $this->specialTask;
    }

    public function setSpecialTask(?SpecialTask $specialTask): static
    {
        $this->specialTask = $specialTask;

        return $this;
    }

    public function getDoneAt(): DateTimeImmutable
    {
        return $this->doneAt;
    }

    public function setDoneAt(DateTimeImmutable $doneAt): static
    {
        $this->doneAt = $doneAt;

        return $this;
    }

    public function getDoneBy(): ?User
    {
        return $this->doneBy;
    }

    public function setDoneBy(?User $doneBy): static
    {
        $this->doneBy = $doneBy;

        return $this;
    }
}

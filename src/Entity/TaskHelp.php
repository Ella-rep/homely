<?php

namespace App\Entity;

use App\Repository\TaskHelpRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Aide propre à un foyer pour une tâche du catalogue. Remplace Task::defaultHelp ;
 * un contenu vide signifie « pas d'aide dans ce foyer ».
 */
#[ORM\Entity(repositoryClass: TaskHelpRepository::class)]
#[ORM\Table(name: 'task_help')]
#[ORM\UniqueConstraint(name: 'UNIQ_TASK_HELP_FOYER_TASK', columns: ['foyer_id', 'task_id'])]
class TaskHelp
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'text')]
    private string $content = '';

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Foyer::class)]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Foyer $foyer,
        #[ORM\ManyToOne(targetEntity: Task::class)]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Task $task,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFoyer(): Foyer
    {
        return $this->foyer;
    }

    public function getTask(): Task
    {
        return $this->task;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function setContent(string $content): static
    {
        $this->content = $content;

        return $this;
    }
}

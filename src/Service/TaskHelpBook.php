<?php

namespace App\Service;

use App\Entity\Foyer;
use App\Entity\RoomTask;
use App\Entity\Task;
use App\Entity\TaskHelp;
use App\Repository\TaskHelpRepository;
use Doctrine\ORM\EntityManagerInterface;

/** Aides ménage : recette du foyer si elle existe, sinon recette de base du catalogue. */
final class TaskHelpBook
{
    public const MAX_LENGTH = 2000;

    public function __construct(
        private readonly TaskHelpRepository $repository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @param RoomTask[] $roomTasks
     *
     * @return array<int, array{text: string, custom: bool, hasDefault: bool}> indexé par id de tâche catalogue
     */
    public function forRoomTasks(Foyer $foyer, array $roomTasks): array
    {
        $tasks = array_map(static fn (RoomTask $roomTask): Task => $roomTask->getTask(), $roomTasks);

        $custom = [];
        foreach ($this->repository->findBy(['foyer' => $foyer, 'task' => $tasks]) as $help) {
            $custom[$help->getTask()->getId()] = $help->getContent();
        }

        $helps = [];
        foreach ($tasks as $task) {
            $override = $custom[$task->getId()] ?? null;
            $helps[$task->getId()] = [
                'text' => $override ?? $this->normalize((string) $task->getDefaultHelp()),
                'custom' => $override !== null,
                'hasDefault' => $task->getDefaultHelp() !== null,
            ];
        }

        return $helps;
    }

    /** Enregistre la saisie d'un foyer (sans flush). Identique à la base = pas de copie. */
    public function save(Foyer $foyer, Task $task, string $input): void
    {
        $content = $this->normalize($input);
        if ($content === $this->normalize((string) $task->getDefaultHelp())) {
            $this->reset($foyer, $task);

            return;
        }

        $help = $this->repository->findOneBy(['foyer' => $foyer, 'task' => $task]);
        if (!$help instanceof TaskHelp) {
            $help = new TaskHelp($foyer, $task);
            $this->entityManager->persist($help);
        }
        $help->setContent($content);
    }

    /** Revient à la recette de base (sans flush). */
    public function reset(Foyer $foyer, Task $task): void
    {
        $help = $this->repository->findOneBy(['foyer' => $foyer, 'task' => $task]);
        if ($help instanceof TaskHelp) {
            $this->entityManager->remove($help);
        }
    }

    private function normalize(string $text): string
    {
        return mb_substr(trim(str_replace("\r\n", "\n", $text)), 0, self::MAX_LENGTH);
    }
}

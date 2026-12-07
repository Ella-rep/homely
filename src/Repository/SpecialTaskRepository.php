<?php

namespace App\Repository;

use App\Entity\Foyer;
use App\Entity\SpecialTask;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SpecialTask>
 */
class SpecialTaskRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SpecialTask::class);
    }

    /**
     * Tâches ponctuelles actives (non clôturées) du foyer : échéance la plus proche d'abord,
     * sans échéance à la fin (ordre de création).
     *
     * @return SpecialTask[]
     */
    public function findActiveByFoyer(Foyer $foyer): array
    {
        $tasks = $this->findBy(['foyer' => $foyer, 'doneAt' => null], ['createdAt' => 'ASC']);

        usort($tasks, static function (SpecialTask $a, SpecialTask $b): int {
            $da = $a->getDueDate();
            $db = $b->getDueDate();

            return match (true) {
                $da === null && $db === null => 0,
                $da === null => 1,
                $db === null => -1,
                default => $da <=> $db,
            };
        });

        return $tasks;
    }
}

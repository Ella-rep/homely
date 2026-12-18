<?php

namespace App\Repository;

use App\Entity\Foyer;
use App\Entity\RoomTask;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RoomTask>
 */
class RoomTaskRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RoomTask::class);
    }

    /**
     * Toutes les tâches planifiées des pièces d'un foyer.
     *
     * @return RoomTask[]
     */
    public function findByFoyer(Foyer $foyer): array
    {
        return $this->createQueryBuilder('rt')
            ->innerJoin('rt.room', 'r')->addSelect('r')
            ->andWhere('r.foyer = :foyer')
            ->setParameter('foyer', $foyer)
            ->getQuery()->getResult();
    }
}

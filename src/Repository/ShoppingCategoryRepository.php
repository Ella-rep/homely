<?php

namespace App\Repository;

use App\Entity\Foyer;
use App\Entity\ShoppingCategory;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ShoppingCategory>
 */
class ShoppingCategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ShoppingCategory::class);
    }

    /** @return ShoppingCategory[] */
    public function findByFoyer(Foyer $foyer): array
    {
        return $this->findBy(['foyer' => $foyer], ['position' => 'ASC', 'id' => 'ASC']);
    }
}

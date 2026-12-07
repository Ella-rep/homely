<?php

namespace App\Repository;

use App\Entity\Foyer;
use App\Entity\ShoppingSuggestion;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ShoppingSuggestion>
 */
class ShoppingSuggestionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ShoppingSuggestion::class);
    }

    public function findOneByKey(Foyer $foyer, string $key): ?ShoppingSuggestion
    {
        return $this->findOneBy(['foyer' => $foyer, 'labelKey' => $key]);
    }

    /** @return ShoppingSuggestion[] les plus utilisées d'abord (autocomplétion). */
    public function findAllByFoyer(Foyer $foyer): array
    {
        return $this->findBy(['foyer' => $foyer], ['useCount' => 'DESC', 'lastUsedAt' => 'DESC'], 300);
    }
}

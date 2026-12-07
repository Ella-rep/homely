<?php

namespace App\Repository;

use App\Entity\Foyer;
use App\Entity\ShoppingItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ShoppingItem>
 */
class ShoppingItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ShoppingItem::class);
    }

    /** @return ShoppingItem[] articles restant à acheter, plus anciens d'abord. */
    public function findPendingByFoyer(Foyer $foyer): array
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.foyer = :foyer')->andWhere('i.checkedAt IS NULL')
            ->setParameter('foyer', $foyer)
            ->orderBy('i.createdAt', 'ASC')->addOrderBy('i.id', 'ASC')
            ->getQuery()->getResult();
    }

    /** @return ShoppingItem[] articles cochés, derniers cochés d'abord. */
    public function findCheckedByFoyer(Foyer $foyer): array
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.foyer = :foyer')->andWhere('i.checkedAt IS NOT NULL')
            ->setParameter('foyer', $foyer)
            ->orderBy('i.checkedAt', 'DESC')
            ->getQuery()->getResult();
    }

    public function countPendingByFoyer(Foyer $foyer): int
    {
        return (int) $this->createQueryBuilder('i')
            ->select('COUNT(i.id)')
            ->andWhere('i.foyer = :foyer')->andWhere('i.checkedAt IS NULL')
            ->setParameter('foyer', $foyer)
            ->getQuery()->getSingleScalarResult();
    }

    public function findPendingByLabel(Foyer $foyer, string $label): ?ShoppingItem
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.foyer = :foyer')->andWhere('i.checkedAt IS NULL')
            ->andWhere('LOWER(i.label) = LOWER(:label)')
            ->setParameter('foyer', $foyer)->setParameter('label', $label)
            ->setMaxResults(1)
            ->getQuery()->getOneOrNullResult();
    }

    public function deleteCheckedByFoyer(Foyer $foyer): int
    {
        return (int) $this->createQueryBuilder('i')
            ->delete()
            ->andWhere('i.foyer = :foyer')->andWhere('i.checkedAt IS NOT NULL')
            ->setParameter('foyer', $foyer)
            ->getQuery()->execute();
    }
}

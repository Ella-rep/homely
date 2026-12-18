<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\RoomTaskRepository;
use App\Repository\ShoppingItemRepository;

/**
 * Chiffre affiché sur la pastille de l'icône de l'app : tâches en retard +
 * articles restant à acheter, sur tous les foyers de l'utilisateur.
 */
final class BadgeCounter
{
    public function __construct(
        private readonly RoomTaskRepository $roomTaskRepository,
        private readonly ShoppingItemRepository $shoppingItemRepository,
    ) {
    }

    public function forUser(User $user): int
    {
        $count = 0;

        foreach ($user->getFoyers() as $foyer) {
            $count += Dirtiness::countByStatus($this->roomTaskRepository->findByFoyer($foyer), Dirtiness::STATUS_OVERDUE);
            $count += $this->shoppingItemRepository->countPendingByFoyer($foyer);
        }

        return $count;
    }
}

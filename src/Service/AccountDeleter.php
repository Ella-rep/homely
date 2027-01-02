<?php

namespace App\Service;

use App\Entity\User;
use App\Exception\LastAdminException;
use App\Repository\FoyerRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Suppression d'un compte (par soi-même ou par un admin). Les foyers sans autre
 * membre sont supprimés ; les foyers partagés créés par le compte passent au
 * membre dont le compte est le plus ancien. Les historiques restent, sans auteur
 * (ON DELETE SET NULL en base).
 */
final class AccountDeleter
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $userRepository,
        private readonly FoyerRepository $foyerRepository,
    ) {
    }

    public function delete(User $user): void
    {
        if ($user->isAdmin() && $this->userRepository->countAdmins() <= 1) {
            throw new LastAdminException();
        }

        $foyers = $user->getFoyers()->toArray();
        foreach ($this->foyerRepository->findBy(['owner' => $user]) as $owned) {
            if (!\in_array($owned, $foyers, true)) {
                $foyers[] = $owned;
            }
        }

        foreach ($foyers as $foyer) {
            $others = array_values(array_filter(
                $foyer->getUsers()->toArray(),
                static fn (User $member) => $member !== $user,
            ));
            $user->removeFoyer($foyer);

            if ($others === []) {
                $this->entityManager->remove($foyer);
            } elseif ($foyer->getOwner() === $user) {
                usort($others, static fn (User $a, User $b) => [$a->getCreatedAt(), $a->getId()] <=> [$b->getCreatedAt(), $b->getId()]);
                $foyer->setOwner($others[0]);
            }
        }

        $this->entityManager->remove($user);
        $this->entityManager->flush();
    }
}

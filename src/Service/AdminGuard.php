<?php

namespace App\Service;

use App\Entity\User;

/** Règles protégeant les actions de l'administration (rôle, suppression, reset). */
final class AdminGuard
{
    public function denialReason(User $actor, User $target, int $adminCount): ?string
    {
        if ($actor === $target) {
            return 'Action impossible sur ton propre compte.';
        }
        if ($target->isAdmin() && $adminCount <= 1) {
            return 'Impossible : c\'est le dernier compte administrateur.';
        }

        return null;
    }
}

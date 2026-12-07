<?php

namespace App\Service;

/** Rayons proposés pour la liste de courses (liste fermée, ordre = ordre d'affichage). */
final class ShoppingCatalog
{
    public const FALLBACK = 'Autre';

    public const CATEGORIES = [
        'Fruits & légumes',
        'Boulangerie',
        'Boucherie & poisson',
        'Crèmerie',
        'Épicerie',
        'Surgelés',
        'Boissons',
        'Hygiène',
        'Entretien',
        self::FALLBACK,
    ];

    /** Rayon valide ou null (valeur libre refusée). */
    public static function canonical(?string $category): ?string
    {
        return \in_array($category, self::CATEGORIES, true) ? $category : null;
    }

    /** Clé de comparaison d'un libellé (insensible à la casse et aux espaces superflus). */
    public static function key(string $label): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/', ' ', $label)));
    }
}

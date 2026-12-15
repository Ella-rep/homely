<?php

namespace App\Service;

/** Rayons par défaut de la liste de courses (copiés dans chaque foyer au premier accès) et clés de comparaison. */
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

    /** Teinte (oklch) de chaque rayon, pour les pastilles et tuiles colorées. */
    public const HUES = [
        'Fruits & légumes' => 145,
        'Boulangerie' => 85,
        'Boucherie & poisson' => 25,
        'Crèmerie' => 230,
        'Épicerie' => 55,
        'Surgelés' => 205,
        'Boissons' => 300,
        'Hygiène' => 340,
        'Entretien' => 180,
        self::FALLBACK => 270,
    ];

    /** Clé de comparaison d'un libellé (insensible à la casse et aux espaces superflus). */
    public static function key(string $label): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/', ' ', $label)));
    }
}

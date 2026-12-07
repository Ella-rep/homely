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

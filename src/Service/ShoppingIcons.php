<?php

namespace App\Service;

/** Icônes (emojis) des articles de courses : devinées par mot-clé, ou choisies dans la bibliothèque. */
final class ShoppingIcons
{
    public const CUSTOM_CATEGORY = '🏷️';

    /** Icône de chaque rayon par défaut. */
    public const CATEGORIES = [
        'Fruits & légumes' => '🥬',
        'Boulangerie' => '🥖',
        'Boucherie & poisson' => '🥩',
        'Crèmerie' => '🧀',
        'Épicerie' => '🥫',
        'Surgelés' => '🧊',
        'Boissons' => '🥤',
        'Hygiène' => '🧴',
        'Entretien' => '🧽',
        ShoppingCatalog::FALLBACK => '📦',
    ];

    /** Mots-clés (sans accents, minuscules) → emoji ; le plus long mot-clé gagne. */
    private const KEYWORDS = [
        // Fruits & légumes
        'pomme de terre' => '🥔', 'patate douce' => '🍠', 'patate' => '🥔', 'pomme' => '🍎', 'poire' => '🍐', 'banane' => '🍌',
        'orange' => '🍊', 'clementine' => '🍊', 'mandarine' => '🍊', 'citron' => '🍋', 'fraise' => '🍓', 'framboise' => '🍓',
        'raisin' => '🍇', 'cerise' => '🍒', 'peche' => '🍑', 'abricot' => '🍑', 'ananas' => '🍍', 'melon' => '🍈',
        'pasteque' => '🍉', 'kiwi' => '🥝', 'mangue' => '🥭', 'avocat' => '🥑', 'tomate' => '🍅', 'carotte' => '🥕',
        'mais' => '🌽', 'poivron' => '🫑', 'concombre' => '🥒', 'courgette' => '🥒', 'salade' => '🥬', 'laitue' => '🥬',
        'epinard' => '🥬', 'chou' => '🥬', 'brocoli' => '🥦', 'champignon' => '🍄', 'oignon' => '🧅', 'echalote' => '🧅',
        'ail' => '🧄', 'aubergine' => '🍆', 'piment' => '🌶️', 'haricot' => '🫘', 'lentille' => '🫘', 'pois chiche' => '🫘',
        'herbe' => '🌿', 'persil' => '🌿', 'basilic' => '🌿', 'coriandre' => '🌿', 'fruit' => '🍎', 'legume' => '🥕',
        // Boulangerie
        'pain' => '🍞', 'baguette' => '🥖', 'croissant' => '🥐', 'brioche' => '🥐', 'viennoiserie' => '🥐', 'gateau' => '🍰',
        'tarte' => '🥧', 'cookie' => '🍪', 'biscuit' => '🍪', 'crepe' => '🥞', 'gaufre' => '🧇', 'bretzel' => '🥨',
        // Viande, poisson, œufs
        'viande' => '🥩', 'steak' => '🥩', 'boeuf' => '🥩', 'cote de porc' => '🥩', 'poulet' => '🍗', 'dinde' => '🍗',
        'jambon' => '🥓', 'bacon' => '🥓', 'lardon' => '🥓', 'saucisse' => '🌭', 'saucisson' => '🌭', 'merguez' => '🌭',
        'poisson' => '🐟', 'saumon' => '🐟', 'thon' => '🐟', 'cabillaud' => '🐟', 'crevette' => '🍤', 'oeuf' => '🥚',
        // Crèmerie
        'lait' => '🥛', 'fromage' => '🧀', 'emmental' => '🧀', 'mozzarella' => '🧀', 'parmesan' => '🧀', 'beurre' => '🧈',
        'yaourt' => '🥛', 'yogourt' => '🥛', 'creme' => '🥛', 'fromage blanc' => '🥛',
        // Épicerie
        'pates' => '🍝', 'spaghetti' => '🍝', 'tagliatelle' => '🍝', 'coquillette' => '🍝', 'nouille' => '🍜', 'riz' => '🍚',
        'farine' => '🌾', 'sucre' => '🍬', 'sel' => '🧂', 'poivre' => '🧂', 'huile' => '🫒', 'olive' => '🫒', 'vinaigre' => '🍶',
        'moutarde' => '🥫', 'ketchup' => '🍅', 'mayonnaise' => '🥫', 'miel' => '🍯', 'confiture' => '🍓', 'chocolat' => '🍫',
        'nutella' => '🍫', 'cereale' => '🥣', 'muesli' => '🥣', 'conserve' => '🥫', 'soupe' => '🍲', 'pizza' => '🍕',
        'frites' => '🍟', 'burger' => '🍔', 'sandwich' => '🥪', 'wrap' => '🌯', 'chips' => '🥔', 'cacahuete' => '🥜',
        'amande' => '🥜', 'noix' => '🥜', 'bonbon' => '🍬', 'glace' => '🍨', 'sushi' => '🍣', 'popcorn' => '🍿',
        // Boissons
        'cafe' => '☕', 'the' => '🍵', 'tisane' => '🍵', 'eau' => '💧', 'jus' => '🧃', 'coca' => '🥤', 'soda' => '🥤',
        'limonade' => '🥤', 'sirop' => '🥤', 'biere' => '🍺', 'vin' => '🍷', 'champagne' => '🍾', 'cidre' => '🍾',
        // Hygiène
        'papier toilette' => '🧻', 'essuie tout' => '🧻', 'mouchoir' => '🧻', 'dentifrice' => '🪥', 'brosse a dents' => '🪥',
        'savon' => '🧼', 'shampoing' => '🧴', 'gel douche' => '🧴', 'deodorant' => '🧴', 'creme solaire' => '🧴', 'rasoir' => '🪒',
        'coton' => '☁️', 'couche' => '👶', 'lingette' => '🧻', 'masque' => '😷', 'parfum' => '🌸',
        // Entretien & maison
        'lessive' => '🧺', 'adoucissant' => '🧺', 'liquide vaisselle' => '🧴', 'vaisselle' => '🍽️', 'eponge' => '🧽',
        'sac poubelle' => '🗑️', 'poubelle' => '🗑️', 'balai' => '🧹', 'javel' => '🧪', 'ampoule' => '💡', 'pile' => '🔋',
        'cartouche gaz' => '🔥', 'gaz' => '🔥', 'bougie' => '🕯️', 'allumette' => '🔥', 'aluminium' => '🧻', 'sopalin' => '🧻',
        // Animaux & plantes
        'croquette' => '🐾', 'litiere' => '🐱', 'chat' => '🐱', 'chien' => '🐶', 'terreau' => '🌱', 'plante' => '🪴',
    ];

    /** Bibliothèque proposée dans le sélecteur d'icône. */
    private const LIBRARY = [
        'Fruits & légumes' => ['🍎', '🍐', '🍊', '🍋', '🍌', '🍉', '🍇', '🍓', '🍒', '🍑', '🍍', '🥝', '🥭', '🥑', '🍅', '🥕', '🌽', '🥔', '🍠', '🥦', '🥬', '🥒', '🫑', '🌶️', '🧅', '🧄', '🍄', '🍆', '🌿', '🫒'],
        'Pain & pâtisserie' => ['🍞', '🥖', '🥐', '🥨', '🥞', '🧇', '🍰', '🥧', '🍪', '🍩', '🧁'],
        'Viande, poisson, œufs' => ['🥩', '🍗', '🥓', '🌭', '🍖', '🐟', '🍤', '🦐', '🥚'],
        'Crèmerie' => ['🥛', '🧀', '🧈', '🍦'],
        'Épicerie' => ['🍝', '🍜', '🍚', '🌾', '🍬', '🍫', '🍯', '🧂', '🍶', '🥫', '🍲', '🍕', '🍔', '🍟', '🥪', '🌯', '🥣', '🥜', '🫘', '🍿', '🍨', '🍣', '🧊'],
        'Boissons' => ['💧', '🥤', '🧃', '☕', '🍵', '🍺', '🍷', '🍾', '🥂', '🍹'],
        'Hygiène' => ['🧻', '🧼', '🧴', '🪥', '🪒', '🧽', '👶', '💊', '🩹', '😷', '🌸', '☁️'],
        'Maison' => ['🧺', '🧹', '🧪', '🗑️', '💡', '🔋', '🔥', '🕯️', '🍽️', '🪴', '🌱', '🎁', '🔧'],
        'Animaux' => ['🐶', '🐱', '🐾', '🐟', '🦴'],
        'Divers' => ['🛒', '📦', '🏷️', '⭐', '❤️'],
    ];

    /** @return array<string, string[]> */
    public function library(): array
    {
        return self::LIBRARY;
    }

    public function isValid(?string $icon): bool
    {
        if ($icon === null || $icon === '') {
            return false;
        }
        foreach (self::LIBRARY as $icons) {
            if (\in_array($icon, $icons, true)) {
                return true;
            }
        }

        return false;
    }

    /** Icône valide choisie par l'utilisateur, ou null (= automatique). */
    public function sanitize(?string $icon): ?string
    {
        $icon = $icon !== null ? trim($icon) : null;

        return $this->isValid($icon) ? $icon : null;
    }

    public function forCategory(string $category): string
    {
        return self::CATEGORIES[$category] ?? self::CUSTOM_CATEGORY;
    }

    /** Icône à afficher : choix manuel, sinon mot-clé du libellé, sinon icône du rayon. */
    public function forLabel(string $label, string $category, ?string $chosen = null): string
    {
        if ($this->isValid($chosen)) {
            return (string) $chosen;
        }

        return $this->guess($label) ?? $this->forCategory($category);
    }

    private function guess(string $label): ?string
    {
        $text = $this->normalize($label);
        if ($text === '') {
            return null;
        }
        $keywords = array_keys(self::KEYWORDS);
        usort($keywords, static fn (string $a, string $b): int => \strlen($b) <=> \strlen($a));
        foreach ($keywords as $keyword) {
            if (preg_match('/(?<![a-z0-9])'.preg_quote($keyword, '/').'(?:s|x)?(?![a-z0-9])/', $text) === 1) {
                return self::KEYWORDS[$keyword];
            }
        }

        return null;
    }

    private function normalize(string $label): string
    {
        $text = mb_strtolower(trim($label));
        $text = strtr($text, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i',
            'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'œ' => 'oe', 'æ' => 'ae', 'ÿ' => 'y',
        ]);

        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', $text));
    }
}

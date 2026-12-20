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

    /** Mots-clés (sans accents, minuscules) → emoji de la bibliothèque ; le plus long mot-clé gagne. */
    private const KEYWORDS = [
        'pomme de terre' => '🥔', 'patate douce' => '🍠', 'patate' => '🥔', 'pomme' => '🍎', 'poire' => '🍐', 'banane' => '🍌', 'orange' => '🍊',
        'clementine' => '🍊', 'mandarine' => '🍊', 'citron' => '🍋', 'fraise' => '🍓', 'framboise' => '🍓', 'myrtille' => '🫐', 'raisin' => '🍇',
        'cerise' => '🍒', 'peche' => '🍑', 'abricot' => '🍑', 'ananas' => '🍍', 'melon' => '🍉', 'pasteque' => '🍉', 'kiwi' => '🥝',
        'mangue' => '🥭', 'noix de coco' => '🥥', 'coco' => '🥥', 'avocat' => '🥑', 'tomate' => '🍅', 'carotte' => '🥕', 'mais' => '🌽',
        'poivron' => '🫑', 'concombre' => '🥒', 'courgette' => '🥒', 'salade' => '🥬', 'laitue' => '🥬', 'epinard' => '🥬', 'chou' => '🥬',
        'brocoli' => '🥦', 'champignon' => '🍄', 'oignon' => '🧅', 'echalote' => '🧅', 'ail' => '🧄', 'aubergine' => '🍆', 'piment' => '🌶️',
        'haricot' => '🫘', 'lentille' => '🫘', 'pois chiche' => '🫘', 'herbe' => '🌿', 'persil' => '🌿', 'basilic' => '🌿', 'coriandre' => '🌿',
        'menthe' => '🌿', 'chataigne' => '🌰', 'fruit' => '🍎', 'legume' => '🥕', 'pain' => '🍞', 'baguette' => '🥖', 'croissant' => '🥐',
        'brioche' => '🥐', 'viennoiserie' => '🥐', 'gateau' => '🍰', 'anniversaire' => '🎂', 'tarte' => '🥧', 'cookie' => '🍪', 'biscuit' => '🍪',
        'donut' => '🍩', 'muffin' => '🧁', 'cupcake' => '🧁', 'crepe' => '🥞', 'gaufre' => '🧇', 'bretzel' => '🥨', 'viande' => '🥩',
        'steak' => '🥩', 'boeuf' => '🥩', 'cote de porc' => '🥩', 'poulet' => '🍗', 'dinde' => '🍗', 'jambon' => '🥓', 'bacon' => '🥓',
        'lardon' => '🥓', 'saucisse' => '🌭', 'saucisson' => '🌭', 'merguez' => '🌭', 'poisson' => '🐟', 'saumon' => '🐟', 'thon' => '🐟',
        'cabillaud' => '🐟', 'crevette' => '🦐', 'homard' => '🦞', 'crabe' => '🦀', 'oeuf' => '🥚', 'lait' => '🥛', 'fromage' => '🧀',
        'emmental' => '🧀', 'mozzarella' => '🧀', 'parmesan' => '🧀', 'beurre' => '🧈', 'yaourt' => '🥛', 'yogourt' => '🥛', 'creme' => '🥛',
        'fromage blanc' => '🥛', 'glace' => '🍦', 'pates' => '🍝', 'spaghetti' => '🍝', 'tagliatelle' => '🍝', 'coquillette' => '🍝',
        'nouille' => '🍜', 'riz' => '🍚', 'farine' => '🌾', 'sucre' => '🍬', 'sel' => '🧂', 'poivre' => '🧂', 'huile' => '🫒', 'olive' => '🫒',
        'vinaigre' => '🍶', 'moutarde' => '🥫', 'ketchup' => '🍅', 'mayonnaise' => '🥫', 'miel' => '🍯', 'confiture' => '🍓', 'chocolat' => '🍫',
        'nutella' => '🍫', 'cereale' => '🥣', 'muesli' => '🥣', 'conserve' => '🥫', 'soupe' => '🍲', 'pizza' => '🍕', 'frites' => '🍟',
        'burger' => '🍔', 'sandwich' => '🥪', 'wrap' => '🌯', 'tacos' => '🌮', 'chips' => '🥔', 'cacahuete' => '🥜', 'amande' => '🥜',
        'noix' => '🥜', 'bonbon' => '🍬', 'sushi' => '🍣', 'popcorn' => '🍿', 'raviolis' => '🥟', 'gyoza' => '🥟', 'curry' => '🍛',
        'bento' => '🍱', 'cafe' => '☕', 'the' => '🍵', 'tisane' => '🍵', 'eau' => '💧', 'jus' => '🧃', 'coca' => '🥤', 'soda' => '🥤',
        'limonade' => '🥤', 'sirop' => '🥤', 'bubble tea' => '🧋', 'biere' => '🍺', 'vin' => '🍷', 'whisky' => '🥃', 'cocktail' => '🍸',
        'champagne' => '🍾', 'cidre' => '🍾', 'biberon' => '🍼', 'papier toilette' => '🧻', 'essuie tout' => '🧻', 'sopalin' => '🧻',
        'mouchoir' => '🧻', 'lingette' => '🧻', 'aluminium' => '🧻', 'dentifrice' => '🪥', 'brosse a dents' => '🪥', 'savon' => '🧼',
        'shampoing' => '🧴', 'gel douche' => '🧴', 'deodorant' => '🧴', 'creme solaire' => '🧴', 'colle' => '🧴', 'rasoir' => '🪒',
        'coton' => '☁️', 'couche' => '👶', 'masque' => '😷', 'parfum' => '🌸', 'maquillage' => '💄', 'rouge a levres' => '💄', 'vernis' => '💅',
        'miroir' => '🪞', 'medicament' => '💊', 'doliprane' => '💊', 'paracetamol' => '💊', 'pharmacie' => '💊', 'pansement' => '🩹',
        'thermometre' => '🌡️', 'tensiometre' => '🩺', 'casserole' => '🍲', 'marmite' => '🍲', 'faitout' => '🍲', 'poele' => '🍳',
        'cocotte' => '🥘', 'plat' => '🥘', 'couteau' => '🔪', 'cuillere' => '🥄', 'fourchette' => '🍴', 'couvert' => '🍴', 'assiette' => '🍽️',
        'baguettes' => '🥢', 'bocal' => '🫙', 'tupperware' => '🥡', 'boite' => '🥡', 'bol' => '🥣', 'tasse' => '☕', 'mug' => '☕',
        'verre' => '🥛', 'carafe' => '💧', 'gourde' => '💧', 'lessive' => '🧺', 'adoucissant' => '🧺', 'liquide vaisselle' => '🧴',
        'vaisselle' => '🍽️', 'eponge' => '🧽', 'sac poubelle' => '🗑️', 'poubelle' => '🗑️', 'balai' => '🧹', 'serpillere' => '🧹',
        'seau' => '🪣', 'javel' => '🧪', 'lit' => '🛏️', 'drap' => '🛏️', 'oreiller' => '🛏️', 'canape' => '🛋️', 'chaise' => '🪑',
        'tapis de bain' => '🛁', 'douche' => '🚿', 'toilettes' => '🚽', 'rideau' => '🪟', 'vitre' => '🪟', 'extincteur' => '🧯', 'cle' => '🔑',
        'serrure' => '🔑', 'porte' => '🚪', 'bougie' => '🕯️', 'cadre' => '🖼️', 'plante' => '🪴', 'terreau' => '🌱', 'marteau' => '🔨',
        'tournevis' => '🪛', 'scie' => '🪚', 'perceuse' => '🔧', 'cle a molette' => '🔧', 'outil' => '🧰', 'vis' => '🔩', 'clou' => '🔩',
        'boulon' => '🔩', 'echelle' => '🪜', 'aimant' => '🧲', 'prise' => '🔌', 'rallonge' => '🔌', 'chargeur' => '🔌', 'cable' => '🔌',
        'ampoule' => '💡', 'pile' => '🔋', 'batterie' => '🔋', 'lampe' => '🔦', 'torche' => '🔦', 'metre' => '📏', 'brique' => '🧱',
        'bois' => '🪵', 'planche' => '🪵', 'peinture' => '🎨', 'pinceau' => '🖌️', 'rouleau' => '🖌️', 'timbre' => '✉️', 'enveloppe' => '✉️',
        'courrier' => '📮', 'lettre' => '✉️', 'colis' => '📦', 'carton' => '📦', 'stylo' => '🖊️', 'crayon' => '✏️', 'feutre' => '🖊️',
        'gomme' => '✏️', 'cahier' => '📓', 'carnet' => '📓', 'bloc note' => '📒', 'trombone' => '📎', 'punaise' => '📌', 'post it' => '🗒️',
        'ciseaux' => '✂️', 'imprimante' => '🖨️', 'cartouche encre' => '🖨️', 'classeur' => '📁', 'chemise' => '📁', 'calendrier' => '📅',
        'agenda' => '📅', 'etiquette' => '🏷️', 'ticket' => '🧾', 'facture' => '🧾', 'papier' => '📄', 'ramette' => '📄', 'feuille' => '📄',
        't shirt' => '👕', 'tee shirt' => '👕', 'pull' => '🧥', 'pantalon' => '👖', 'jean' => '👖', 'chaussette' => '🧦', 'veste' => '🧥',
        'manteau' => '🧥', 'robe' => '👗', 'chaussure' => '👟', 'basket' => '👟', 'tong' => '🩴', 'casquette' => '🧢', 'bonnet' => '🧢',
        'gant' => '🧤', 'echarpe' => '🧣', 'sac a main' => '👜', 'sac a dos' => '🎒', 'cartable' => '🎒', 'peluche' => '🧸', 'jouet' => '🧸',
        'hochet' => '🪀', 'yoyo' => '🪀', 'ballon' => '🎈', 'epingle' => '🧷', 'jeu' => '🎲', 'puzzle' => '🧩', 'console' => '🎮',
        'manette' => '🎮', 'livre' => '📚', 'bd' => '📚', 'croquette' => '🐾', 'litiere' => '🐱', 'chat' => '🐱', 'chien' => '🐶', 'os' => '🦴',
        'oiseau' => '🐦', 'lapin' => '🐰', 'hamster' => '🐹', 'graine' => '🌱', 'fleur' => '🌻', 'tulipe' => '🌷', 'rose' => '🌹', 'arbre' => '🌳',
        'pierre' => '🪨', 'tente' => '⛺', 'velo' => '🚲', 'parapluie' => '☂️', 'essence' => '⛽', 'carburant' => '⛽', 'gaz' => '🔥',
        'cartouche gaz' => '🔥', 'allumette' => '🔥', 'briquet' => '🔥', 'cadeau' => '🎁', 'sapin' => '🎄', 'noel' => '🎅', 'fete' => '🎉',
        'confettis' => '🎉', 'cinema' => '🎬', 'musique' => '🎵', 'casque' => '🎧', 'ecouteurs' => '🎧', 'telephone' => '📱',
        'ordinateur' => '💻', 'voyage' => '✈️', 'voiture' => '🚗',
    ];

    /** Bibliothèque proposée dans le sélecteur d'icône (chaque emoji a son SVG dans public/assets/icons/emoji/). */
    private const LIBRARY = [
        'Fruits & légumes' => ['🍎', '🍐', '🍊', '🍋', '🍌', '🍉', '🍇', '🍓', '🫐', '🍒', '🍑', '🍍', '🥝', '🥭', '🥥', '🥑', '🍅', '🥕', '🌽', '🥔', '🍠', '🥦', '🥬', '🥒', '🫑', '🌶️', '🧅', '🧄', '🍄', '🍆', '🌿', '🫒', '🌰'],
        'Pain & pâtisserie' => ['🍞', '🥖', '🥐', '🥨', '🥞', '🧇', '🍰', '🎂', '🥧', '🍪', '🍩', '🧁'],
        'Viande, poisson, œufs' => ['🥩', '🍗', '🥓', '🌭', '🍖', '🐟', '🍤', '🦐', '🦞', '🦀', '🥚'],
        'Crèmerie' => ['🥛', '🧀', '🧈', '🍦'],
        'Épicerie' => ['🍝', '🍜', '🍚', '🌾', '🍬', '🍫', '🍯', '🧂', '🍶', '🥫', '🍲', '🍕', '🍔', '🍟', '🥪', '🌯', '🌮', '🥗', '🍛', '🍱', '🥟', '🥣', '🥜', '🫘', '🍿', '🍨', '🍣', '🧊'],
        'Boissons' => ['💧', '🥤', '🧃', '☕', '🍵', '🫖', '🧋', '🍼', '🍺', '🍷', '🥃', '🍸', '🍾', '🥂', '🍹'],
        'Hygiène & santé' => ['🧻', '🧼', '🧴', '🪥', '🪒', '🧽', '💊', '🩹', '🩺', '🌡️', '😷', '💄', '💅', '🪞', '🌸', '☁️'],
        'Cuisine' => ['🍳', '🥘', '🍲', '🔪', '🥄', '🍴', '🍽️', '🥢', '🫙', '🥡', '🥣', '☕'],
        'Maison' => ['🔥', '🧺', '🧹', '🪣', '🧪', '🗑️', '🛏️', '🛋️', '🪑', '🚿', '🛁', '🚽', '🪟', '🧯', '🔑', '🚪', '🕯️', '🪴', '🖼️'],
        'Bricolage' => ['🔧', '🔨', '🪛', '🪚', '🧰', '🔩', '⚙️', '🪜', '🧲', '🔌', '💡', '🔋', '🔦', '📏', '🧱', '🪵', '🎨', '🖌️'],
        'Papeterie & courrier' => ['✉️', '📮', '📬', '📦', '✏️', '🖊️', '📓', '📒', '📎', '📌', '✂️', '🖨️', '📁', '📅', '🏷️', '🗒️', '🧾', '📄'],
        'Vêtements' => ['👕', '👖', '🧦', '🧥', '👗', '👟', '🧢', '🧤', '🧣', '👜', '🎒', '🩴'],
        'Bébé & enfants' => ['👶', '🍼', '🧸', '🪀', '🎈', '🧷', '🎲', '🧩', '🎮', '📚'],
        'Animaux' => ['🐶', '🐱', '🐾', '🐟', '🦴', '🐦', '🐰', '🐹'],
        'Jardin & extérieur' => ['🌱', '🪴', '🌻', '🌷', '🌹', '🌳', '🪨', '⛺', '🚲', '☂️', '⛽'],
        'Fêtes & loisirs' => ['🎁', '🎄', '🎅', '🎉', '🎬', '🎵', '🎧', '📱', '💻', '✈️', '🚗'],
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
        // Les icônes de rayon par défaut restent valides.
        return \in_array($icon, self::CATEGORIES, true) || $icon === self::CUSTOM_CATEGORY;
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

    /** Nom du fichier SVG d'un emoji : points de code en hexadécimal séparés par « - », sans le sélecteur de variante (ex. « 1f35d »). */
    public function code(string $emoji): string
    {
        $parts = [];
        foreach (mb_str_split($emoji) as $char) {
            $codepoint = mb_ord($char);
            if ($codepoint !== 0xFE0F) {
                $parts[] = dechex($codepoint);
            }
        }

        return implode('-', $parts);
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

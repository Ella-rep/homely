<?php

namespace App\Service;

use App\Entity\Foyer;
use App\Entity\ShoppingCategory;
use App\Repository\ShoppingCategoryRepository;
use Doctrine\ORM\EntityManagerInterface;

/** Rayons de courses d'un foyer : défauts créés au premier accès, ajout et suppression libres. */
final class ShoppingCategories
{
    public const MAX_LENGTH = 40;

    public function __construct(
        private readonly ShoppingCategoryRepository $repository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Libellés des rayons dans l'ordre d'affichage (« Autre » toujours en dernier).
     *
     * @return string[]
     */
    public function labels(Foyer $foyer): array
    {
        $rows = $this->repository->findByFoyer($foyer);
        if ($rows === []) {
            foreach (ShoppingCatalog::CATEGORIES as $i => $label) {
                $this->entityManager->persist((new ShoppingCategory())->setFoyer($foyer)->setLabel($label)->setPosition($i));
            }
            $this->entityManager->flush();
            $rows = $this->repository->findByFoyer($foyer);
        }

        $labels = array_map(static fn (ShoppingCategory $c): string => $c->getLabel(), $rows);
        $labels = array_values(array_filter($labels, static fn (string $l): bool => $l !== ShoppingCatalog::FALLBACK));
        $labels[] = ShoppingCatalog::FALLBACK;

        return $labels;
    }

    /** Rayon existant (insensible à la casse) ou null. */
    public function canonical(Foyer $foyer, ?string $label): ?string
    {
        $key = ShoppingCatalog::key((string) $label);
        foreach ($this->labels($foyer) as $existing) {
            if ($key !== '' && ShoppingCatalog::key($existing) === $key) {
                return $existing;
            }
        }

        return null;
    }

    /** Crée le rayon s'il n'existe pas ; renvoie son libellé, ou null si le nom est invalide. */
    public function add(Foyer $foyer, string $label): ?string
    {
        $label = trim((string) preg_replace('/\s+/', ' ', $label));
        if ($label === '' || mb_strlen($label) > self::MAX_LENGTH) {
            return null;
        }
        if (($existing = $this->canonical($foyer, $label)) !== null) {
            return $existing;
        }

        $position = 0;
        foreach ($this->repository->findByFoyer($foyer) as $c) {
            $position = max($position, $c->getPosition() + 1);
        }
        $this->entityManager->persist((new ShoppingCategory())->setFoyer($foyer)->setLabel($label)->setPosition($position));
        $this->entityManager->flush();

        return $label;
    }

    /** Renomme un rayon (sauf « Autre ») ; articles et suggestions suivent. Renvoie le nouveau libellé ou null. */
    public function rename(Foyer $foyer, string $label, string $newLabel): ?string
    {
        $label = $this->canonical($foyer, $label);
        $newLabel = trim((string) preg_replace('/\s+/', ' ', $newLabel));
        if ($label === null || $label === ShoppingCatalog::FALLBACK || $newLabel === '' || mb_strlen($newLabel) > self::MAX_LENGTH) {
            return null;
        }
        if ($newLabel === $label) {
            return $label;
        }
        // Nom déjà pris par un autre rayon (casse ignorée) : refus ; simple changement de casse du même rayon : OK.
        $existing = $this->canonical($foyer, $newLabel);
        if ($existing !== null && $existing !== $label) {
            return null;
        }

        $this->entityManager->createQuery('UPDATE App\Entity\ShoppingCategory c SET c.label = :new WHERE c.foyer = :foyer AND c.label = :old')
            ->setParameters(['new' => $newLabel, 'foyer' => $foyer, 'old' => $label])
            ->execute();
        foreach (['App\Entity\ShoppingItem', 'App\Entity\ShoppingSuggestion'] as $entity) {
            $this->entityManager->createQuery("UPDATE $entity e SET e.category = :new WHERE e.foyer = :foyer AND e.category = :old")
                ->setParameters(['new' => $newLabel, 'foyer' => $foyer, 'old' => $label])
                ->execute();
        }

        return $newLabel;
    }

    /** Supprime un rayon (sauf « Autre ») : ses articles et suggestions passent dans « Autre ». */
    public function remove(Foyer $foyer, string $label): bool
    {
        $label = $this->canonical($foyer, $label);
        if ($label === null || $label === ShoppingCatalog::FALLBACK) {
            return false;
        }

        foreach (['App\Entity\ShoppingItem', 'App\Entity\ShoppingSuggestion'] as $entity) {
            $this->entityManager->createQuery("UPDATE $entity e SET e.category = :fallback WHERE e.foyer = :foyer AND e.category = :label")
                ->setParameters(['fallback' => ShoppingCatalog::FALLBACK, 'foyer' => $foyer, 'label' => $label])
                ->execute();
        }
        $this->entityManager->createQuery('DELETE FROM App\Entity\ShoppingCategory c WHERE c.foyer = :foyer AND c.label = :label')
            ->setParameters(['foyer' => $foyer, 'label' => $label])
            ->execute();

        return true;
    }

    /** Change la teinte (0-359) d'un rayon ; false si rayon inconnu ou teinte invalide. */
    public function setHue(Foyer $foyer, string $label, int $hue): bool
    {
        $label = $this->canonical($foyer, $label);
        if ($label === null || $hue < 0 || $hue > 359) {
            return false;
        }
        $this->labels($foyer);
        $this->entityManager->createQuery('UPDATE App\Entity\ShoppingCategory c SET c.hue = :hue WHERE c.foyer = :foyer AND c.label = :label')
            ->setParameters(['hue' => $hue, 'foyer' => $foyer, 'label' => $label])
            ->execute();

        return true;
    }

    /** Monte ou descend un rayon d'un cran (« Autre » reste en dernier). */
    public function move(Foyer $foyer, string $label, string $direction): bool
    {
        $label = $this->canonical($foyer, $label);
        if ($label === null || $label === ShoppingCatalog::FALLBACK || !\in_array($direction, ['up', 'down'], true)) {
            return false;
        }

        $this->labels($foyer);
        $rows = array_values(array_filter(
            $this->repository->findByFoyer($foyer),
            static fn (ShoppingCategory $c): bool => $c->getLabel() !== ShoppingCatalog::FALLBACK,
        ));
        $index = null;
        foreach ($rows as $i => $row) {
            if ($row->getLabel() === $label) {
                $index = $i;
            }
        }
        $target = $direction === 'up' ? $index - 1 : $index + 1;
        if ($index === null || !isset($rows[$target])) {
            return false;
        }

        [$rows[$index], $rows[$target]] = [$rows[$target], $rows[$index]];
        foreach ($rows as $i => $row) {
            $row->setPosition($i);
        }
        $this->entityManager->flush();

        return true;
    }

    /**
     * Teinte (oklch) par rayon : choisie par l'utilisateur, sinon valeur du catalogue, sinon dérivée du nom.
     *
     * @param string[] $labels
     *
     * @return array<string, int>
     */
    public function hues(Foyer $foyer, array $labels): array
    {
        $custom = [];
        foreach ($this->repository->findByFoyer($foyer) as $c) {
            if ($c->getHue() !== null) {
                $custom[$c->getLabel()] = $c->getHue();
            }
        }

        $hues = [];
        foreach ($labels as $label) {
            $hues[$label] = $custom[$label] ?? ShoppingCatalog::HUES[$label] ?? crc32($label) % 360;
        }

        return $hues;
    }
}

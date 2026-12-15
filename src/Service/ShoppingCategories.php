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

    /**
     * Teinte (oklch) par rayon : valeur du catalogue pour les rayons d'origine, dérivée du nom sinon.
     *
     * @param string[] $labels
     *
     * @return array<string, int>
     */
    public function hues(array $labels): array
    {
        $hues = [];
        foreach ($labels as $label) {
            $hues[$label] = ShoppingCatalog::HUES[$label] ?? crc32($label) % 360;
        }

        return $hues;
    }
}

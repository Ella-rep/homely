<?php

namespace App\Controller;

use App\Entity\Foyer;
use App\Entity\ShoppingItem;
use App\Entity\ShoppingSuggestion;
use App\Entity\User;
use App\Repository\ShoppingItemRepository;
use App\Repository\ShoppingSuggestionRepository;
use App\Service\CurrentFoyer;
use App\Service\ShoppingCatalog;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Liste de courses partagée du foyer actif. */
#[IsGranted('ROLE_USER')]
final class ShoppingController extends AbstractController
{
    public function __construct(
        private readonly ShoppingItemRepository $itemRepository,
        private readonly ShoppingSuggestionRepository $suggestionRepository,
        private readonly CurrentFoyer $currentFoyer,
        private readonly EntityManagerInterface $entityManager,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
    ) {
    }

    #[Route('/courses', name: 'app_shopping', methods: ['GET'])]
    public function index(): Response
    {
        $foyer = $this->foyer();

        $pending = $this->itemRepository->findPendingByFoyer($foyer);

        // Articles à acheter regroupés par rayon, dans l'ordre du catalogue.
        $groups = [];
        foreach (ShoppingCatalog::CATEGORIES as $category) {
            $groups[$category] = [];
        }
        foreach ($pending as $item) {
            $groups[ShoppingCatalog::canonical($item->getCategory()) ?? ShoppingCatalog::FALLBACK][] = $item;
        }
        $groups = array_filter($groups);

        $pendingKeys = array_map(static fn (ShoppingItem $i): string => ShoppingCatalog::key($i->getLabel()), $pending);
        $history = $this->suggestionRepository->findAllByFoyer($foyer);
        // Données de recherche/suggestions (filtrées côté navigateur, rayon par défaut inclus).
        $suggestions = array_map(static fn (ShoppingSuggestion $s): array => [
            'l' => $s->getLabel(),
            'c' => $s->getCategory(),
            'p' => \in_array($s->getLabelKey(), $pendingKeys, true),
        ], $history);

        return $this->render('shopping/index.html.twig', [
            'groups' => $groups,
            'pendingCount' => \count($pending),
            'checked' => $this->itemRepository->findCheckedByFoyer($foyer),
            'categories' => ShoppingCatalog::CATEGORIES,
            'suggestions' => $suggestions,
            'hues' => ShoppingCatalog::HUES,
        ]);
    }

    #[Route('/courses/ajouter', name: 'app_shopping_add', methods: ['POST'])]
    public function add(Request $request): Response
    {
        $this->checkCsrf('add_shopping_item', $request);
        $foyer = $this->foyer();

        $label = trim((string) $request->request->get('name'));
        $quantity = trim((string) $request->request->get('quantity'));
        if ($label === '' || mb_strlen($label) > 120 || mb_strlen($quantity) > 40) {
            $this->addFlash('error', 'Nom obligatoire (120 caractères max), quantité 40 max.');

            return $this->redirectToRoute('app_shopping');
        }

        // Doublon non coché : on ne recrée pas l'article.
        if ($this->itemRepository->findPendingByLabel($foyer, $label) instanceof ShoppingItem) {
            $this->addFlash('error', sprintf('« %s » est déjà dans la liste.', $label));

            return $this->redirectToRoute('app_shopping');
        }

        /** @var User $user */
        $user = $this->getUser();

        // Rayon : choisi, sinon celui déjà utilisé pour cet article, sinon « Autre ».
        $key = ShoppingCatalog::key($label);
        $suggestion = $this->suggestionRepository->findOneByKey($foyer, $key);
        $category = ShoppingCatalog::canonical((string) $request->request->get('category'))
            ?? $suggestion?->getCategory()
            ?? ShoppingCatalog::FALLBACK;

        if (!$suggestion instanceof ShoppingSuggestion) {
            $suggestion = (new ShoppingSuggestion())->setFoyer($foyer)->setLabel($label)->setLabelKey($key);
            $this->entityManager->persist($suggestion);
        }
        $suggestion->setCategory($category)->touch();

        $item = (new ShoppingItem())
            ->setFoyer($foyer)
            ->setLabel($label)
            ->setCategory($category)
            ->setQuantity($quantity !== '' ? $quantity : null)
            ->setAddedBy($user);

        $this->entityManager->persist($item);
        $this->entityManager->flush();

        return $this->redirectToRoute('app_shopping');
    }

    #[Route('/courses/{id}/basculer', name: 'app_shopping_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function toggle(int $id, Request $request): Response
    {
        $item = $this->findOrFail($id);
        $this->checkCsrf('toggle_shopping_item', $request);

        /** @var User $user */
        $user = $this->getUser();
        $item->isChecked() ? $item->uncheck() : $item->check($user);
        $this->entityManager->flush();

        return $this->redirectToRoute('app_shopping');
    }

    #[Route('/courses/{id}/rayon', name: 'app_shopping_category', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function setCategory(int $id, Request $request): Response
    {
        $item = $this->findOrFail($id);
        $this->checkCsrf('category_shopping_item', $request);

        $category = ShoppingCatalog::canonical((string) $request->request->get('category'));
        if ($category === null) {
            $this->addFlash('error', 'Rayon invalide.');

            return $this->redirectToRoute('app_shopping');
        }

        $item->setCategory($category);
        // Mémorise le nouveau rayon pour les prochains ajouts de cet article.
        $suggestion = $this->suggestionRepository->findOneByKey($this->foyer(), ShoppingCatalog::key($item->getLabel()));
        $suggestion?->setCategory($category);
        $this->entityManager->flush();

        return $this->redirectToRoute('app_shopping');
    }

    #[Route('/courses/{id}/supprimer', name: 'app_shopping_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(int $id, Request $request): Response
    {
        $item = $this->findOrFail($id);
        $this->checkCsrf('delete_shopping_item', $request);

        $this->entityManager->remove($item);
        $this->entityManager->flush();

        return $this->redirectToRoute('app_shopping');
    }

    #[Route('/courses/vider-coches', name: 'app_shopping_clear', methods: ['POST'])]
    public function clearChecked(Request $request): Response
    {
        $this->checkCsrf('clear_shopping_checked', $request);

        $count = $this->itemRepository->deleteCheckedByFoyer($this->foyer());
        $this->addFlash('success', sprintf('%d article%s retiré%s.', $count, $count > 1 ? 's' : '', $count > 1 ? 's' : ''));

        return $this->redirectToRoute('app_shopping');
    }

    private function foyer(): Foyer
    {
        return $this->currentFoyer->get() ?? throw $this->createNotFoundException('Aucun foyer.');
    }

    private function findOrFail(int $id): ShoppingItem
    {
        $item = $this->itemRepository->find($id);

        /** @var User $user */
        $user = $this->getUser();

        if (!$item instanceof ShoppingItem || !$item->getFoyer() || !$user->getFoyers()->contains($item->getFoyer())) {
            throw $this->createNotFoundException('Article introuvable.');
        }

        return $item;
    }

    private function checkCsrf(string $id, Request $request): void
    {
        if (!$this->csrfTokenManager->isTokenValid(new CsrfToken($id, (string) $request->request->get('_csrf_token')))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }
}

<?php

namespace App\Controller;

use App\Entity\Foyer;
use App\Entity\ShoppingItem;
use App\Entity\ShoppingSuggestion;
use App\Entity\User;
use App\Repository\ShoppingItemRepository;
use App\Repository\ShoppingSuggestionRepository;
use App\Service\CurrentFoyer;
use App\Service\PushNotifier;
use App\Service\ShoppingCategories;
use App\Service\ShoppingIcons;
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
        private readonly ShoppingCategories $categories,
        private readonly ShoppingIcons $icons,
        private readonly CurrentFoyer $currentFoyer,
        private readonly EntityManagerInterface $entityManager,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly PushNotifier $pushNotifier,
    ) {
    }

    #[Route('/courses', name: 'app_shopping', methods: ['GET'])]
    public function index(): Response
    {
        $foyer = $this->foyer();

        $pending = $this->itemRepository->findPendingByFoyer($foyer);

        // Articles à acheter regroupés par rayon, dans l'ordre du catalogue.
        $labels = $this->categories->labels($foyer);
        $groups = [];
        foreach ($labels as $category) {
            $groups[$category] = [];
        }
        foreach ($pending as $item) {
            $category = \in_array($item->getCategory(), $labels, true) ? $item->getCategory() : ShoppingCatalog::FALLBACK;
            $groups[$category][] = $item;
        }
        $groups = array_filter($groups);

        $pendingKeys = array_map(static fn (ShoppingItem $i): string => ShoppingCatalog::key($i->getLabel()), $pending);
        $history = $this->suggestionRepository->findAllByFoyer($foyer);
        // Données de recherche/suggestions (filtrées côté navigateur, rayon par défaut inclus).
        $suggestions = array_map(fn (ShoppingSuggestion $s): array => [
            'l' => $s->getLabel(),
            'c' => $s->getCategory(),
            'p' => \in_array($s->getLabelKey(), $pendingKeys, true),
            'i' => $this->icons->code($this->icons->forLabel($s->getLabel(), $s->getCategory(), $s->getIcon())),
        ], $history);

        return $this->render('shopping/index.html.twig', [
            'groups' => $groups,
            'pendingCount' => \count($pending),
            'checked' => $this->itemRepository->findCheckedByFoyer($foyer),
            'categories' => $labels,
            'suggestions' => $suggestions,
            'hues' => $this->categories->hues($foyer, $labels),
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
        $category = $this->resolveCategory($foyer, $request)
            ?? $this->categories->canonical($foyer, $suggestion?->getCategory())
            ?? ShoppingCatalog::FALLBACK;

        if (!$suggestion instanceof ShoppingSuggestion) {
            $suggestion = (new ShoppingSuggestion())->setFoyer($foyer)->setLabel($label)->setLabelKey($key);
            $this->entityManager->persist($suggestion);
        }
        $suggestion->setCategory($category)->touch();
        // Icône : choix explicite, sinon celle mémorisée pour cet article (null = automatique).
        $icon = $this->icons->sanitize((string) $request->request->get('icon')) ?? $this->icons->sanitize($suggestion->getIcon());
        $suggestion->setIcon($icon);

        $item = (new ShoppingItem())
            ->setFoyer($foyer)
            ->setLabel($label)
            ->setCategory($category)
            ->setIcon($icon)
            ->setQuantity($quantity !== '' ? $quantity : null)
            ->setAddedBy($user);

        $this->entityManager->persist($item);
        $this->entityManager->flush();

        // Prévient les autres membres du foyer (envoyé après la réponse HTTP).
        $this->pushNotifier->notify(
            array_filter($foyer->getUsers()->toArray(), static fn (User $member): bool => $member->getId() !== $user->getId()),
            'Courses',
            sprintf('%s a ajouté %s', $user->getPseudo(), $label.($quantity !== '' ? sprintf(' (%s)', $quantity) : '')),
            '/courses',
            'shopping-'.$foyer->getId(),
        );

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

        $category = $this->resolveCategory($this->foyer(), $request);
        if ($category === null) {
            $this->addFlash('error', 'Rayon invalide.');

            return $this->redirectToRoute('app_shopping');
        }

        $icon = $this->icons->sanitize((string) $request->request->get('icon'));
        $item->setCategory($category)->setIcon($icon);
        // Mémorise le nouveau rayon et la nouvelle icône pour les prochains ajouts de cet article.
        $suggestion = $this->suggestionRepository->findOneByKey($this->foyer(), ShoppingCatalog::key($item->getLabel()));
        $suggestion?->setCategory($category)->setIcon($icon);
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

    #[Route('/courses/rayons/ajouter', name: 'app_shopping_category_add', methods: ['POST'])]
    public function addCategory(Request $request): Response
    {
        $this->checkCsrf('add_shopping_category', $request);

        if ($this->categories->add($this->foyer(), (string) $request->request->get('name')) === null) {
            $this->addFlash('error', sprintf('Nom de rayon obligatoire (%d caractères max).', ShoppingCategories::MAX_LENGTH));
        }

        return $this->redirectToRoute('app_shopping');
    }

    #[Route('/courses/rayons/renommer', name: 'app_shopping_category_rename', methods: ['POST'])]
    public function renameCategory(Request $request): Response
    {
        $this->checkCsrf('rename_shopping_category', $request);

        if ($this->categories->rename($this->foyer(), (string) $request->request->get('name'), (string) $request->request->get('new_name')) === null) {
            $this->addFlash('error', 'Renommage impossible (nom vide, déjà pris, ou rayon « Autre »).');
        }

        return $this->redirectToRoute('app_shopping');
    }

    #[Route('/courses/rayons/couleur', name: 'app_shopping_category_hue', methods: ['POST'])]
    public function hueCategory(Request $request): Response
    {
        $this->checkCsrf('hue_shopping_category', $request);

        if (!$this->categories->setHue($this->foyer(), (string) $request->request->get('name'), (int) $request->request->get('hue'))) {
            $this->addFlash('error', 'Couleur invalide.');
        }

        return $this->redirectToRoute('app_shopping');
    }

    #[Route('/courses/rayons/deplacer', name: 'app_shopping_category_move', methods: ['POST'])]
    public function moveCategory(Request $request): Response
    {
        $this->checkCsrf('move_shopping_category', $request);

        $this->categories->move($this->foyer(), (string) $request->request->get('name'), (string) $request->request->get('direction'));

        return $this->redirectToRoute('app_shopping');
    }

    #[Route('/courses/rayons/supprimer', name: 'app_shopping_category_delete', methods: ['POST'])]
    public function deleteCategory(Request $request): Response
    {
        $this->checkCsrf('delete_shopping_category', $request);

        if (!$this->categories->remove($this->foyer(), (string) $request->request->get('name'))) {
            $this->addFlash('error', 'Ce rayon ne peut pas être supprimé.');
        }

        return $this->redirectToRoute('app_shopping');
    }

    /** Rayon choisi (liste) ou nouveau rayon saisi (créé à la volée) ; null si aucun. */
    private function resolveCategory(Foyer $foyer, Request $request): ?string
    {
        $new = trim((string) $request->request->get('new_category'));
        if ($new !== '') {
            return $this->categories->add($foyer, $new);
        }

        return $this->categories->canonical($foyer, (string) $request->request->get('category'));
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

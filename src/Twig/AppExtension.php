<?php

namespace App\Twig;

use App\Entity\Foyer;
use App\Entity\ShoppingItem;
use App\Entity\User;
use App\Repository\ShoppingItemRepository;
use App\Service\BadgeCounter;
use App\Service\CurrentFoyer;
use App\Service\ShoppingIcons;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class AppExtension extends AbstractExtension
{
    public function __construct(
        private readonly string $appVersion,
        private readonly CurrentFoyer $currentFoyer,
        private readonly ShoppingItemRepository $shoppingItemRepository,
        private readonly ShoppingIcons $shoppingIcons,
        private readonly BadgeCounter $badgeCounter,
        private readonly Security $security,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('app_version', $this->getAppVersion(...)),
            new TwigFunction('asset_v', $this->assetVersion(...)),
            new TwigFunction('current_foyer', $this->getCurrentFoyer(...)),
            new TwigFunction('app_badge_count', $this->getAppBadgeCount(...)),
            new TwigFunction('shopping_pending_count', $this->getShoppingPendingCount(...)),
            new TwigFunction('shopping_progress', $this->getShoppingProgress(...)),
            new TwigFunction('shopping_icon', fn (ShoppingItem $item): string => $this->shoppingIcons->forLabel($item->getLabel(), $item->getCategory(), $item->getIcon())),
            new TwigFunction('shopping_category_icon', $this->shoppingIcons->forCategory(...)),
            new TwigFunction('emoji_code', $this->shoppingIcons->code(...)),
            new TwigFunction('shopping_icon_library', $this->shoppingIcons->library(...)),
        ];
    }

    public function getAppVersion(): string
    {
        return $this->appVersion;
    }

    /** Chemin d'asset suffixé par la date de modification du fichier : le navigateur recharge dès qu'il change. */
    public function assetVersion(string $path): string
    {
        $mtime = @filemtime(\dirname(__DIR__, 2).'/public/'.$path);

        return '/'.$path.($mtime ? '?v='.$mtime : '');
    }

    public function getCurrentFoyer(): ?Foyer
    {
        return $this->currentFoyer->get();
    }

    /** Pastille de l'icône de l'app : articles restant à acheter, tous foyers de l'utilisateur confondus. */
    public function getAppBadgeCount(): int
    {
        $user = $this->security->getUser();

        return $user instanceof User ? $this->badgeCounter->forUser($user) : 0;
    }

    /** Nombre d'articles restant à acheter dans le foyer actif (pastille de l'icône courses). */
    public function getShoppingPendingCount(): int
    {
        $foyer = $this->currentFoyer->get();

        return $foyer instanceof Foyer ? $this->shoppingItemRepository->countPendingByFoyer($foyer) : 0;
    }

    /**
     * Avancement de la liste de courses du foyer actif : articles restants, déjà cochés, part cochée (null si liste vide).
     *
     * @return array{pending: int, checked: int, percent: int|null}
     */
    public function getShoppingProgress(): array
    {
        $foyer = $this->currentFoyer->get();
        if (!$foyer instanceof Foyer) {
            return ['pending' => 0, 'checked' => 0, 'percent' => null];
        }
        $pending = $this->shoppingItemRepository->countPendingByFoyer($foyer);
        $checked = \count($this->shoppingItemRepository->findCheckedByFoyer($foyer));
        $total = $pending + $checked;

        return ['pending' => $pending, 'checked' => $checked, 'percent' => $total > 0 ? (int) round($checked / $total * 100) : null];
    }
}

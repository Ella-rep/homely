<?php

namespace App\Controller;

use App\Entity\PushSubscription;
use App\Entity\User;
use App\Repository\PushSubscriptionRepository;
use App\Service\PushNotifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Abonnement / désabonnement aux notifications push de l'appareil courant.
 * Appelé en JSON depuis la page Paramètres (jeton CSRF dans l'en-tête X-CSRF-Token).
 */
#[IsGranted('ROLE_USER')]
final class PushController extends AbstractController
{
    public const CSRF_ID = 'push';

    /** Services push des navigateurs : le serveur n'envoie qu'à ces domaines (anti-SSRF). */
    private const ALLOWED_HOST_SUFFIXES = ['googleapis.com', 'mozilla.com', 'mozaws.net', 'windows.com', 'apple.com'];

    public function __construct(
        private readonly PushSubscriptionRepository $subscriptions,
        private readonly EntityManagerInterface $entityManager,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly PushNotifier $notifier,
    ) {
    }

    #[Route('/push/abonner', name: 'app_push_subscribe', methods: ['POST'])]
    public function subscribe(Request $request): JsonResponse
    {
        $this->checkCsrf($request);
        $data = $this->payload($request);

        $endpoint = (string) ($data['endpoint'] ?? '');
        $keys = \is_array($data['keys'] ?? null) ? $data['keys'] : [];
        $publicKey = (string) ($keys['p256dh'] ?? '');
        $authToken = (string) ($keys['auth'] ?? '');

        if (!$this->isAllowedEndpoint($endpoint) || $publicKey === '' || $authToken === ''
            || mb_strlen($publicKey) > 255 || mb_strlen($authToken) > 64) {
            return new JsonResponse(['error' => 'Abonnement invalide.'], 400);
        }

        /** @var User $user */
        $user = $this->getUser();

        // Même appareil, autre compte : l'abonnement est rattaché à l'utilisateur courant.
        $subscription = $this->subscriptions->findOneByEndpoint($endpoint) ?? (new PushSubscription())->setEndpoint($endpoint);
        $subscription->setUser($user)->setPublicKey($publicKey)->setAuthToken($authToken);

        $this->entityManager->persist($subscription);
        $this->entityManager->flush();

        return new JsonResponse(['ok' => true]);
    }

    #[Route('/push/desabonner', name: 'app_push_unsubscribe', methods: ['POST'])]
    public function unsubscribe(Request $request): JsonResponse
    {
        $this->checkCsrf($request);
        $endpoint = (string) ($this->payload($request)['endpoint'] ?? '');

        /** @var User $user */
        $user = $this->getUser();

        $subscription = $this->subscriptions->findOneByEndpoint($endpoint);
        if ($subscription instanceof PushSubscription && $subscription->getUser()?->getId() === $user->getId()) {
            $this->entityManager->remove($subscription);
            $this->entityManager->flush();
        }

        return new JsonResponse(['ok' => true]);
    }

    #[Route('/push/test', name: 'app_push_test', methods: ['POST'])]
    public function test(Request $request): JsonResponse
    {
        $this->checkCsrf($request);

        /** @var User $user */
        $user = $this->getUser();

        if (!$this->notifier->isEnabled()) {
            return new JsonResponse(['error' => 'Notifications non configurées sur le serveur (clés VAPID manquantes).'], 503);
        }

        $devices = $this->subscriptions->countByUser($user);
        $this->notifier->notify([$user], 'Homely', 'Notification de test : tout fonctionne ✓', '/parametres', 'test');
        $this->notifier->flush();

        return new JsonResponse(['devices' => $devices]);
    }

    private function checkCsrf(Request $request): void
    {
        $token = new CsrfToken(self::CSRF_ID, (string) $request->headers->get('X-CSRF-Token'));
        if (!$this->csrfTokenManager->isTokenValid($token)) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }

    /** @return array<string, mixed> */
    private function payload(Request $request): array
    {
        $data = json_decode($request->getContent(), true);

        return \is_array($data) ? $data : [];
    }

    private function isAllowedEndpoint(string $endpoint): bool
    {
        if ($endpoint === '' || mb_strlen($endpoint) > 1000) {
            return false;
        }

        $parts = parse_url($endpoint);
        if (!\is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || !isset($parts['host'])) {
            return false;
        }

        $host = strtolower($parts['host']);
        foreach (self::ALLOWED_HOST_SUFFIXES as $suffix) {
            if ($host === $suffix || str_ends_with($host, '.'.$suffix)) {
                return true;
            }
        }

        return false;
    }
}

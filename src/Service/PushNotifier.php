<?php

namespace App\Service;

use App\Entity\PushSubscription;
use App\Entity\User;
use App\Repository\PushSubscriptionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Psr\Log\LoggerInterface;

/**
 * Envoi de notifications Web Push (VAPID). Les messages sont mis en file par
 * notify() puis envoyés par flush() : PushFlushSubscriber l'appelle après l'envoi
 * de la réponse HTTP, la commande app:push:overdue-tasks l'appelle elle-même.
 * Sans clés VAPID configurées, tout est silencieusement désactivé.
 */
final class PushNotifier
{
    /** @var list<array{user: User, message: array<string, string>}> */
    private array $queue = [];

    public function __construct(
        private readonly PushSubscriptionRepository $subscriptions,
        private readonly EntityManagerInterface $entityManager,
        private readonly BadgeCounter $badges,
        private readonly LoggerInterface $logger,
        private readonly string $vapidPublicKey,
        private readonly string $vapidPrivateKey,
        private readonly string $vapidSubject,
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->vapidPublicKey !== '' && $this->vapidPrivateKey !== '' && $this->vapidSubject !== '';
    }

    /**
     * @param iterable<User> $users
     */
    public function notify(iterable $users, string $title, string $body, string $url = '/', ?string $tag = null): void
    {
        if (!$this->isEnabled()) {
            return;
        }

        $message = ['title' => $title, 'body' => $body, 'url' => $url];
        if ($tag !== null) {
            $message['tag'] = $tag;
        }

        foreach ($users as $user) {
            $this->queue[] = ['user' => $user, 'message' => $message];
        }
    }

    /** Envoie la file ; retourne le nombre de notifications tentées. Ne lève jamais d'exception. */
    public function flush(): int
    {
        if ($this->queue === [] || !$this->isEnabled()) {
            $this->queue = [];

            return 0;
        }

        $queue = $this->queue;
        $this->queue = [];

        try {
            $webPush = new WebPush([
                'VAPID' => [
                    'subject' => $this->vapidSubject,
                    'publicKey' => $this->vapidPublicKey,
                    'privateKey' => $this->vapidPrivateKey,
                ],
            ], [], 10);

            /** @var array<string, PushSubscription> $byEndpoint */
            $byEndpoint = [];
            /** @var array<int, int> $badgeByUser */
            $badgeByUser = [];
            $sent = 0;

            foreach ($queue as ['user' => $user, 'message' => $message]) {
                $userId = (int) $user->getId();
                $badgeByUser[$userId] ??= $this->badges->forUser($user);
                $payload = json_encode($message + ['badge' => $badgeByUser[$userId]], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

                foreach ($this->subscriptions->findByUser($user) as $subscription) {
                    $webPush->queueNotification(
                        Subscription::create([
                            'endpoint' => $subscription->getEndpoint(),
                            'publicKey' => $subscription->getPublicKey(),
                            'authToken' => $subscription->getAuthToken(),
                            'contentEncoding' => 'aes128gcm',
                        ]),
                        $payload,
                        ['TTL' => 86400, 'urgency' => 'normal'],
                    );
                    $byEndpoint[$subscription->getEndpoint()] = $subscription;
                    ++$sent;
                }
            }

            foreach ($webPush->flush() as $report) {
                if ($report->isSuccess()) {
                    continue;
                }

                $endpoint = $report->getEndpoint();
                if ($report->isSubscriptionExpired() && isset($byEndpoint[$endpoint])) {
                    $this->entityManager->remove($byEndpoint[$endpoint]);
                    continue;
                }

                $this->logger->warning('Échec Web Push : {reason}', ['reason' => $report->getReason(), 'endpoint' => $endpoint]);
            }

            $this->entityManager->flush();

            return $sent;
        } catch (\Throwable $e) {
            $this->logger->error('Web Push impossible : {message}', ['message' => $e->getMessage()]);

            return 0;
        }
    }
}

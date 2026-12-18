<?php

namespace App\EventSubscriber;

use App\Service\PushNotifier;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/** Envoie les notifications push en file une fois la réponse HTTP partie (pas de latence pour l'utilisateur). */
final class PushFlushSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly PushNotifier $notifier)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::TERMINATE => 'onTerminate'];
    }

    public function onTerminate(TerminateEvent $event): void
    {
        $this->notifier->flush();
    }
}

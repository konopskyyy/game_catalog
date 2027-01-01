<?php

declare(strict_types=1);

namespace App\Newsletter\Application\Unsubscribe;

use App\Newsletter\Domain\Exception\SubscriptionNotFound;
use App\Newsletter\Domain\Repository\SubscriberRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final class UnsubscribeHandler
{
    public function __construct(
        private readonly SubscriberRepositoryInterface $subscribers,
    ) {
    }

    public function __invoke(UnsubscribeCommand $message): void
    {
        $subscriber = $this->subscribers->findByToken($message->token) ?? throw new SubscriptionNotFound();
        $this->subscribers->remove($subscriber);
    }
}

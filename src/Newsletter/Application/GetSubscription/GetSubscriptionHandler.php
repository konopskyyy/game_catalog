<?php

declare(strict_types=1);

namespace App\Newsletter\Application\GetSubscription;

use App\Newsletter\Domain\Repository\SubscriberRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final class GetSubscriptionHandler
{
    public function __construct(
        private readonly SubscriberRepositoryInterface $subscribers,
    ) {
    }

    public function __invoke(GetSubscriptionQuery $message): ?SubscriptionDto
    {
        $subscriber = $this->subscribers->findByToken($message->token);

        return $subscriber ? new SubscriptionDto($subscriber->getEmail()) : null;
    }
}

<?php

declare(strict_types=1);

namespace App\Newsletter\Application\RequestUnsubscribe;

use App\Newsletter\Application\Port\NewsletterMailerInterface;
use App\Newsletter\Domain\Repository\SubscriberRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final class RequestUnsubscribeHandler
{
    public function __construct(
        private readonly SubscriberRepositoryInterface $subscribers,
        private readonly NewsletterMailerInterface $mailer,
    ) {
    }

    public function __invoke(RequestUnsubscribeCommand $message): void
    {
        $subscriber = $this->subscribers->findByEmail($message->email);

        if (null !== $subscriber) {
            $this->mailer->sendUnsubscribeLink($subscriber);
        }
    }
}

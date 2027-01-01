<?php

declare(strict_types=1);

namespace App\Newsletter\Application\Subscribe;

use App\Newsletter\Application\Port\NewsletterMailerInterface;
use App\Newsletter\Domain\Entity\Subscriber;
use App\Newsletter\Domain\Repository\SubscriberRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final class SubscribeHandler
{
    public function __construct(
        private readonly SubscriberRepositoryInterface $subscribers,
        private readonly NewsletterMailerInterface $mailer,
    ) {
    }

    public function __invoke(SubscribeCommand $message): void
    {
        $subscriber = $this->subscribers->findByEmail($message->email);

        // The visitor gets the same answer in both cases; only the owner of the address learns more.
        if ($subscriber?->isConfirmed()) {
            $this->mailer->sendUnsubscribeLink($subscriber);

            return;
        }

        if (null === $subscriber) {
            $subscriber = new Subscriber($message->email);
            $this->subscribers->save($subscriber);
        }

        $this->mailer->sendConfirmation($subscriber);
    }
}

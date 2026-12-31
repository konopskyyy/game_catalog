<?php

declare(strict_types=1);

namespace App\Newsletter\Application\Confirm;

use App\Newsletter\Application\Port\NewsletterMailerInterface;
use App\Newsletter\Domain\Exception\SubscriptionNotFound;
use App\Newsletter\Domain\Repository\SubscriberRepositoryInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final class ConfirmHandler
{
    public function __construct(
        private readonly SubscriberRepositoryInterface $subscribers,
        private readonly NewsletterMailerInterface $mailer,
        private readonly ClockInterface $clock,
    ) {
    }

    public function __invoke(ConfirmCommand $message): void
    {
        $subscriber = $this->subscribers->findByToken($message->token) ?? throw new SubscriptionNotFound();

        // A second click on the button must not send another welcome message.
        if ($subscriber->isConfirmed()) {
            return;
        }

        $subscriber->confirm($this->clock->now());
        $this->subscribers->save($subscriber);
        $this->mailer->sendWelcome($subscriber);
    }
}

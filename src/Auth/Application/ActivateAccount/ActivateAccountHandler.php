<?php

declare(strict_types=1);

namespace App\Auth\Application\ActivateAccount;

use App\Auth\Domain\Exception\ActivationTokenNotFound;
use App\Auth\Domain\Repository\UserRepositoryInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final class ActivateAccountHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly ClockInterface $clock,
    ) {
    }

    public function __invoke(ActivateAccountCommand $message): void
    {
        $user = $this->users->findByActivationToken($message->token) ?? throw new ActivationTokenNotFound();

        if ($user->isActivated()) {
            return;
        }

        $now = $this->clock->now();
        if ($user->isActivationExpired($now)) {
            throw new ActivationTokenNotFound();
        }

        $user->activate($now);
        $this->users->save($user);
    }
}

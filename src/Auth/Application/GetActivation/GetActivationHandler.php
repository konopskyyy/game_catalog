<?php

declare(strict_types=1);

namespace App\Auth\Application\GetActivation;

use App\Auth\Domain\Repository\UserRepositoryInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final class GetActivationHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly ClockInterface $clock,
    ) {
    }

    public function __invoke(GetActivationQuery $message): ?ActivationDto
    {
        $user = $this->users->findByActivationToken($message->token);

        return null === $user || $user->isActivationExpired($this->clock->now()) ? null : new ActivationDto($user->getEmail());
    }
}

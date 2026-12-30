<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Messenger;

use App\Shared\Application\Port\CommandBusInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Exception\ValidationFailedException as MiddlewareValidationFailedException;
use Symfony\Component\Messenger\HandleTrait;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

final class CommandBus implements CommandBusInterface
{
    use HandleTrait;

    public function __construct(
        #[Autowire(service: 'command.bus')]
        MessageBusInterface $commandBus,
    ) {
        $this->messageBus = $commandBus;
    }

    #[\Override]
    public function dispatch(object $command): mixed
    {
        try {
            return $this->handle($command);
        } catch (MiddlewareValidationFailedException $e) {
            // callers only need to know the exception that handlers throw too
            throw new ValidationFailedException($command, $e->getViolations());
        }
    }
}

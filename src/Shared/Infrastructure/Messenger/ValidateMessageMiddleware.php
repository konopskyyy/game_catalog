<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Messenger;

use App\Shared\Application\Port\MessageValidatorInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Exception\ValidationFailedException;

final class ValidateMessageMiddleware implements MiddlewareInterface
{
    /**
     * @param iterable<MessageValidatorInterface> $validators
     */
    public function __construct(
        #[AutowireIterator(MessageValidatorInterface::class)]
        private readonly iterable $validators,
    ) {
    }

    #[\Override]
    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        $message = $envelope->getMessage();
        $violations = new ConstraintViolationList();
        foreach ($this->validators as $validator) {
            if ($message instanceof ($validator::messageClass())) {
                $violations->addAll($validator->validate($message));
            }
        }

        if (\count($violations) > 0) {
            throw new ValidationFailedException($message, $violations);
        }

        return $stack->next()->handle($envelope, $stack);
    }
}

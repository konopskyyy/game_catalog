<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\CreateGame;

use App\Catalog\Game\Application\Common\GameRules;
use App\Shared\Application\Port\MessageValidatorInterface;
use Symfony\Component\Validator\ConstraintViolationListInterface;

final class CreateGameValidator implements MessageValidatorInterface
{
    public function __construct(private readonly GameRules $rules)
    {
    }

    #[\Override]
    public static function messageClass(): string
    {
        return CreateGameCommand::class;
    }

    #[\Override]
    public function validate(object $message): ConstraintViolationListInterface
    {
        \assert($message instanceof CreateGameCommand);

        return $this->rules->check($message, null);
    }
}

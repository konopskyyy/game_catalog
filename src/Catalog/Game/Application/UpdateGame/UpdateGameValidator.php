<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\UpdateGame;

use App\Catalog\Game\Application\Common\GameRules;
use App\Shared\Application\Port\MessageValidatorInterface;
use Symfony\Component\Validator\ConstraintViolationListInterface;

final class UpdateGameValidator implements MessageValidatorInterface
{
    public function __construct(private readonly GameRules $rules)
    {
    }

    #[\Override]
    public static function messageClass(): string
    {
        return UpdateGameCommand::class;
    }

    #[\Override]
    public function validate(object $message): ConstraintViolationListInterface
    {
        \assert($message instanceof UpdateGameCommand);

        return $this->rules->check($message, $message->id);
    }
}

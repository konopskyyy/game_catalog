<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Application\CreateDictionaryEntry;

use App\Catalog\Dictionary\Domain\Repository\DictionaryEntryRepositoryInterface;
use App\Shared\Application\Port\MessageValidatorInterface;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\ConstraintViolationListInterface;

final class CreateDictionaryEntryValidator implements MessageValidatorInterface
{
    public function __construct(private readonly DictionaryEntryRepositoryInterface $dictionary)
    {
    }

    #[\Override]
    public static function messageClass(): string
    {
        return CreateDictionaryEntryCommand::class;
    }

    #[\Override]
    public function validate(object $message): ConstraintViolationListInterface
    {
        \assert($message instanceof CreateDictionaryEntryCommand);
        $violations = new ConstraintViolationList();
        if ($this->dictionary->exists($message->key, $message->value)) {
            $violations->add(new ConstraintViolation('Ta wartość już istnieje w słowniku.', null, [], $message, 'value', $message->value));
        }

        return $violations;
    }
}

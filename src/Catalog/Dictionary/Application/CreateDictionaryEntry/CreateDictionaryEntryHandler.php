<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Application\CreateDictionaryEntry;

use App\Catalog\Dictionary\Domain\Entity\DictionaryEntry;
use App\Catalog\Dictionary\Domain\Repository\DictionaryEntryRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Exception\ValidationFailedException;

#[AsMessageHandler(bus: 'command.bus')]
final class CreateDictionaryEntryHandler
{
    public function __construct(private readonly DictionaryEntryRepositoryInterface $dictionary)
    {
    }

    public function __invoke(CreateDictionaryEntryCommand $command): void
    {
        if ($this->dictionary->exists($command->key, $command->value)) {
            $message = 'Ta wartość już istnieje w słowniku.';

            throw new ValidationFailedException($command, new ConstraintViolationList([new ConstraintViolation($message, null, [], $command, 'value', $command->value)]));
        }

        $this->dictionary->save(new DictionaryEntry($command->key, $command->value));
    }
}

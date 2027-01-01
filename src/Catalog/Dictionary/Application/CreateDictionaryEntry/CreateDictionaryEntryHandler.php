<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Application\CreateDictionaryEntry;

use App\Catalog\Dictionary\Domain\Entity\DictionaryEntry;
use App\Catalog\Dictionary\Domain\Repository\DictionaryEntryRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final class CreateDictionaryEntryHandler
{
    public function __construct(private readonly DictionaryEntryRepositoryInterface $dictionary)
    {
    }

    public function __invoke(CreateDictionaryEntryCommand $command): void
    {
        $this->dictionary->save(new DictionaryEntry($command->key, $command->value, $command->label));
    }
}

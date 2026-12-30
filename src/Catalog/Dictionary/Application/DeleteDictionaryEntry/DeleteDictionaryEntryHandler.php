<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Application\DeleteDictionaryEntry;

use App\Catalog\Dictionary\Domain\Entity\DictionaryEntry;
use App\Catalog\Dictionary\Domain\Exception\DictionaryEntryNotFound;
use App\Catalog\Dictionary\Domain\Exception\DictionaryValueInUse;
use App\Catalog\Dictionary\Domain\Repository\DictionaryEntryRepositoryInterface;
use App\Catalog\Dictionary\Domain\Repository\TypeUsageInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final class DeleteDictionaryEntryHandler
{
    public function __construct(
        private readonly DictionaryEntryRepositoryInterface $dictionary,
        private readonly TypeUsageInterface $typeUsage,
    ) {
    }

    public function __invoke(DeleteDictionaryEntryCommand $command): void
    {
        $entry = $this->dictionary->findById($command->id) ?? throw new DictionaryEntryNotFound();
        if (DictionaryEntry::KEY_TYPE === $entry->getKey() && $this->typeUsage->isTypeUsed($entry->getValue())) {
            throw new DictionaryValueInUse();
        }

        $this->dictionary->remove($entry);
    }
}

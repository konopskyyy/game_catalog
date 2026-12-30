<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Application\ListDictionaryEntries;

use App\Catalog\Dictionary\Application\TypeLabels\TypeLabels;
use App\Catalog\Dictionary\Domain\Entity\DictionaryEntry;
use App\Catalog\Dictionary\Domain\Repository\DictionaryEntryRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final class ListDictionaryEntriesHandler
{
    public function __construct(private readonly DictionaryEntryRepositoryInterface $dictionary)
    {
    }

    /**
     * @return list<DictionaryEntryDto>
     */
    public function __invoke(ListDictionaryEntriesQuery $query): array
    {
        return array_map(
            static fn (DictionaryEntry $e): DictionaryEntryDto => new DictionaryEntryDto($e->getId(), $e->getKey(), $e->getValue(), TypeLabels::label($e->getValue())),
            $this->dictionary->findByKey($query->key),
        );
    }
}

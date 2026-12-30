<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\SearchCatalog;

use App\Catalog\Dictionary\Application\TypeLabels\TypeLabels;
use App\Catalog\Dictionary\Domain\Entity\DictionaryEntry;
use App\Catalog\Dictionary\Domain\Repository\DictionaryEntryRepositoryInterface;
use App\Catalog\Game\Domain\Repository\GameRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final class SearchCatalogHandler
{
    public function __construct(
        private readonly GameRepositoryInterface $games,
        private readonly DictionaryEntryRepositoryInterface $dictionary,
    ) {
    }

    public function __invoke(SearchCatalogQuery $query): array
    {
        $result = $this->games->searchCatalog($query->q, $query->type, $query->sort, $query->page);
        $counts = $this->games->countByType();
        $types = array_map(
            static fn (string $value): array => ['value' => $value, 'label' => TypeLabels::label($value), 'count' => $counts[$value] ?? 0],
            $this->dictionary->findValues(DictionaryEntry::KEY_TYPE),
        );
        usort($types, static fn (array $a, array $b): int => strcasecmp($a['label'], $b['label']));

        return [
            'games' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
            'types' => $types,
        ];
    }
}

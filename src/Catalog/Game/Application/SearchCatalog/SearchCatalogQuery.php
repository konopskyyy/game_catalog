<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\SearchCatalog;

final class SearchCatalogQuery
{
    /** The only accepted values of "sort": a user value never reaches orderBy(). */
    public const SORTS = [
        'featured' => 'Polecane',
        'newest' => 'Najnowsze premiery',
        'oldest' => 'Najstarsze premiery',
        'title' => 'Tytuł A–Z',
    ];

    public readonly string $q;
    public readonly string $type;
    public readonly string $sort;
    public readonly int $page;

    public function __construct(string $q = '', string $type = '', string $sort = 'featured', int $page = 1)
    {
        $this->q = trim($q);
        $this->type = mb_strtolower(trim($type));
        $this->sort = \array_key_exists($sort, self::SORTS) ? $sort : 'featured';
        $this->page = max(1, $page);
    }
}

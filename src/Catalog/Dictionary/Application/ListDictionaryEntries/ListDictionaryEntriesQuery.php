<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Application\ListDictionaryEntries;

final class ListDictionaryEntriesQuery
{
    public function __construct(public readonly string $key = 'type')
    {
    }
}

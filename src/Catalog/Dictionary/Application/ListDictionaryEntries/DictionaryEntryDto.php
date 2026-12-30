<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Application\ListDictionaryEntries;

use Symfony\Component\Uid\Uuid;

final class DictionaryEntryDto
{
    public function __construct(
        public readonly Uuid $id,
        public readonly string $key,
        public readonly string $value,
        public readonly string $label,
    ) {
    }
}

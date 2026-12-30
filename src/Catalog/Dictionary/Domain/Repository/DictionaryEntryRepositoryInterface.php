<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Domain\Repository;

use App\Catalog\Dictionary\Domain\Entity\DictionaryEntry;
use Symfony\Component\Uid\Uuid;

interface DictionaryEntryRepositoryInterface
{
    /**
     * @return list<string>
     */
    public function findValues(string $key): array;

    /**
     * @return list<DictionaryEntry>
     */
    public function findByKey(string $key): array;

    public function findById(Uuid $id): ?DictionaryEntry;

    public function exists(string $key, string $value): bool;

    public function save(DictionaryEntry $entry): void;

    public function remove(DictionaryEntry $entry): void;
}

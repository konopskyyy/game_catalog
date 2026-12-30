<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Domain\Repository;

/**
 * Lets the dictionary ask whether a type is in use, without depending on games.
 */
interface TypeUsageInterface
{
    public function isTypeUsed(string $type): bool;
}

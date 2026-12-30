<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Application\DeleteDictionaryEntry;

use Symfony\Component\Uid\Uuid;

final class DeleteDictionaryEntryCommand
{
    public function __construct(public readonly Uuid $id)
    {
    }
}

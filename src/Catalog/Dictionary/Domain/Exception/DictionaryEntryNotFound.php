<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Domain\Exception;

final class DictionaryEntryNotFound extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Nie znaleziono wpisu słownika.');
    }
}

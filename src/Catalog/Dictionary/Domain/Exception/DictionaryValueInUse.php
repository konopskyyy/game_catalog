<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Domain\Exception;

final class DictionaryValueInUse extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Ta wartość jest używana w grach, więc nie można jej usunąć.');
    }
}

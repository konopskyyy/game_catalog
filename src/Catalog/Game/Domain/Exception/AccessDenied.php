<?php

declare(strict_types=1);

namespace App\Catalog\Game\Domain\Exception;

final class AccessDenied extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Brak uprawnień do tej gry.');
    }
}

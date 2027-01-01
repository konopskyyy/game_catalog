<?php

declare(strict_types=1);

namespace App\Catalog\Game\Domain\Exception;

final class AccessDenied extends \DomainException
{
    public function __construct(string $message = 'Brak uprawnień do tej gry.')
    {
        parent::__construct($message);
    }
}

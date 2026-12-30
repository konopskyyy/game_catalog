<?php

declare(strict_types=1);

namespace App\Catalog\Game\Domain\Exception;

final class GameNotFound extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Nie znaleziono gry.');
    }
}

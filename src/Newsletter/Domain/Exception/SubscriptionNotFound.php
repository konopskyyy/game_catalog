<?php

declare(strict_types=1);

namespace App\Newsletter\Domain\Exception;

final class SubscriptionNotFound extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Nie znaleziono zapisu na newsletter.');
    }
}

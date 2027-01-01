<?php

declare(strict_types=1);

namespace App\Auth\Domain\Exception;

final class ActivationTokenNotFound extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Nie znaleziono konta do aktywacji.');
    }
}

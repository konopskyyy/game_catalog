<?php

declare(strict_types=1);

namespace App\Auth\Application\ActivateAccount;

final class ActivateAccountCommand
{
    public function __construct(public readonly string $token)
    {
    }
}

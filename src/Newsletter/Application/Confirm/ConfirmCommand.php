<?php

declare(strict_types=1);

namespace App\Newsletter\Application\Confirm;

final class ConfirmCommand
{
    public function __construct(public readonly string $token)
    {
    }
}

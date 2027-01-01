<?php

declare(strict_types=1);

namespace App\Newsletter\Application\Unsubscribe;

final class UnsubscribeCommand
{
    public function __construct(public readonly string $token)
    {
    }
}

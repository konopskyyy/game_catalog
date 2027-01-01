<?php

declare(strict_types=1);

namespace App\Auth\Application\GetActivation;

final class GetActivationQuery
{
    public function __construct(public readonly string $token)
    {
    }
}

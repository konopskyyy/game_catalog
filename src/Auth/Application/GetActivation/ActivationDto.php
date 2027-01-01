<?php

declare(strict_types=1);

namespace App\Auth\Application\GetActivation;

final readonly class ActivationDto
{
    public function __construct(public string $email)
    {
    }
}

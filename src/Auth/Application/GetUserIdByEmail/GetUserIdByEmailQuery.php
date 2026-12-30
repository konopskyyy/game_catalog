<?php

declare(strict_types=1);

namespace App\Auth\Application\GetUserIdByEmail;

final class GetUserIdByEmailQuery
{
    public function __construct(public readonly string $email)
    {
    }
}

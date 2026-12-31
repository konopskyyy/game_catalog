<?php

declare(strict_types=1);

namespace App\Newsletter\Application\GetSubscription;

final class SubscriptionDto
{
    public function __construct(public readonly string $email)
    {
    }
}

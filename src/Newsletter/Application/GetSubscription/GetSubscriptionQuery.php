<?php

declare(strict_types=1);

namespace App\Newsletter\Application\GetSubscription;

final class GetSubscriptionQuery
{
    public function __construct(public readonly string $token)
    {
    }
}

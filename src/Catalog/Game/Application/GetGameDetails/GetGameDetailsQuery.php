<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\GetGameDetails;

final class GetGameDetailsQuery
{
    public function __construct(public readonly string $slug)
    {
    }
}

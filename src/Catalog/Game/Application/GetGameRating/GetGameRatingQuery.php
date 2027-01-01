<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\GetGameRating;

use Symfony\Component\Uid\Uuid;

final readonly class GetGameRatingQuery
{
    public function __construct(
        public string $slug,
        public ?Uuid $userId = null,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\GetGameRating;

final readonly class GameRatingDto
{
    public function __construct(
        public ?float $average = null,
        public int $count = 0,
        public ?int $userRating = null,
    ) {
    }
}

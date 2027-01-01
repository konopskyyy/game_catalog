<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\RateGame;

use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

final class RateGameCommand
{
    #[Assert\Range(min: 1, max: 5, notInRangeMessage: 'Ocena musi być liczbą od 1 do 5.')]
    public readonly int $value;

    public function __construct(
        public readonly string $slug,
        public readonly Uuid $userId,
        int $value,
    ) {
        $this->value = $value;
    }
}

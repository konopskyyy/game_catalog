<?php

declare(strict_types=1);

namespace App\Catalog\Game\Domain\Repository;

use App\Auth\Domain\Entity\User;
use App\Catalog\Game\Domain\Entity\Game;
use App\Catalog\Game\Domain\Entity\GameRating;

interface GameRatingRepositoryInterface
{
    public function findByGameAndUser(Game $game, User $user): ?GameRating;

    /**
     * @return array{average: float|null, count: int}
     */
    public function summaryForGame(Game $game): array;

    public function save(GameRating $rating): void;
}

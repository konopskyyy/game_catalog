<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\GetGameRating;

use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Catalog\Game\Domain\Repository\GameRatingRepositoryInterface;
use App\Catalog\Game\Domain\Repository\GameRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final class GetGameRatingHandler
{
    public function __construct(
        private readonly GameRepositoryInterface $games,
        private readonly UserRepositoryInterface $users,
        private readonly GameRatingRepositoryInterface $ratings,
    ) {
    }

    public function __invoke(GetGameRatingQuery $query): GameRatingDto
    {
        $game = $this->games->findBySlug($query->slug);
        if (null === $game) {
            return new GameRatingDto();
        }

        $summary = $this->ratings->summaryForGame($game);
        $userRating = null;
        if (null !== $query->userId) {
            $user = $this->users->findById($query->userId);
            if (null !== $user) {
                $userRating = $this->ratings->findByGameAndUser($game, $user)?->getValue();
            }
        }

        return new GameRatingDto($summary['average'], $summary['count'], $userRating);
    }
}

<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\RateGame;

use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Catalog\Game\Domain\Entity\GameRating;
use App\Catalog\Game\Domain\Exception\GameNotFound;
use App\Catalog\Game\Domain\Repository\GameRatingRepositoryInterface;
use App\Catalog\Game\Domain\Repository\GameRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final class RateGameHandler
{
    public function __construct(
        private readonly GameRepositoryInterface $games,
        private readonly UserRepositoryInterface $users,
        private readonly GameRatingRepositoryInterface $ratings,
    ) {
    }

    public function __invoke(RateGameCommand $command): void
    {
        $game = $this->games->findBySlug($command->slug) ?? throw new GameNotFound();
        $user = $this->users->findById($command->userId) ?? throw new \DomainException('Nie znaleziono użytkownika.');

        $rating = $this->ratings->findByGameAndUser($game, $user);
        if (null === $rating) {
            $rating = new GameRating($game, $user, $command->value);
        } else {
            $rating->setValue($command->value);
        }

        $this->ratings->save($rating);
    }
}

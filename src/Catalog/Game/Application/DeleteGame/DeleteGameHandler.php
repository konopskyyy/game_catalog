<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\DeleteGame;

use App\Catalog\Game\Application\Port\CoverStorageInterface;
use App\Catalog\Game\Domain\Exception\AccessDenied;
use App\Catalog\Game\Domain\Exception\GameNotFound;
use App\Catalog\Game\Domain\Repository\GameRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final class DeleteGameHandler
{
    public function __construct(
        private readonly GameRepositoryInterface $games,
        private readonly CoverStorageInterface $covers,
    ) {
    }

    public function __invoke(DeleteGameCommand $command): void
    {
        $game = $this->games->findById($command->id) ?? throw new GameNotFound();
        if (!$command->isAdmin && !$game->getOwner()->getId()->equals($command->actorId)) {
            throw new AccessDenied();
        }

        $cover = $game->getCoverImage();
        $this->games->remove($game);
        $this->covers->delete($cover);
    }
}

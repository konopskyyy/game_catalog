<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\DeleteGame;

use App\Catalog\Game\Application\Port\CoverStorageInterface;
use App\Catalog\Game\Application\Port\MediaStorageInterface;
use App\Catalog\Game\Domain\Entity\GameMedia;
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
        private readonly MediaStorageInterface $mediaStorage,
    ) {
    }

    public function __invoke(DeleteGameCommand $command): void
    {
        $game = $this->games->findById($command->id) ?? throw new GameNotFound();
        if (!$command->isAdmin && !$game->getOwner()->getId()->equals($command->actorId)) {
            throw new AccessDenied();
        }

        $cover = $game->getCoverImage();
        $media = array_map(static fn (GameMedia $item): string => $item->getPath(), $game->getMedia());
        $this->games->remove($game);
        array_map($this->mediaStorage->delete(...), $media);
        $this->covers->delete($cover);
    }
}

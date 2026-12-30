<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\UpdateGame;

use App\Catalog\Game\Application\Common\GameWriter;
use App\Catalog\Game\Domain\Exception\AccessDenied;
use App\Catalog\Game\Domain\Exception\GameNotFound;
use App\Catalog\Game\Domain\Repository\GameRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Uid\Uuid;

#[AsMessageHandler(bus: 'command.bus')]
final class UpdateGameHandler
{
    public function __construct(
        private readonly GameRepositoryInterface $games,
        private readonly GameWriter $writer,
    ) {
    }

    public function __invoke(UpdateGameCommand $command): Uuid
    {
        $game = $this->games->findById($command->id) ?? throw new GameNotFound();
        if (!$command->isAdmin && !$game->getOwner()->getId()->equals($command->actorId)) {
            throw new AccessDenied();
        }

        $this->writer->write($game, $command);

        return $game->getId();
    }
}

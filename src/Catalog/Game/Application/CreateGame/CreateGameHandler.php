<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\CreateGame;

use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Catalog\Game\Application\Common\GameWriter;
use App\Catalog\Game\Domain\Entity\Game;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Uid\Uuid;

#[AsMessageHandler(bus: 'command.bus')]
final class CreateGameHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly GameWriter $writer,
    ) {
    }

    public function __invoke(CreateGameCommand $command): Uuid
    {
        $owner = $this->users->findById($command->ownerId) ?? throw new \DomainException('Nie znaleziono właściciela gry.');
        $game = (new Game())->setOwner($owner);
        $this->writer->write($game, $command);

        return $game->getId();
    }
}

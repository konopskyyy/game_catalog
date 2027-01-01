<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\AddGameComment;

use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Catalog\Game\Domain\Entity\GameComment;
use App\Catalog\Game\Domain\Exception\GameNotFound;
use App\Catalog\Game\Domain\Repository\GameCommentRepositoryInterface;
use App\Catalog\Game\Domain\Repository\GameRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Uid\Uuid;

#[AsMessageHandler(bus: 'command.bus')]
final class AddGameCommentHandler
{
    public function __construct(
        private readonly GameRepositoryInterface $games,
        private readonly UserRepositoryInterface $users,
        private readonly GameCommentRepositoryInterface $comments,
    ) {
    }

    public function __invoke(AddGameCommentCommand $command): Uuid
    {
        $game = $this->games->findBySlug($command->slug) ?? throw new GameNotFound();
        $author = $this->users->findById($command->authorId) ?? throw new \DomainException('Nie znaleziono użytkownika.');

        $comment = new GameComment($game, $author, $command->content);
        $this->comments->save($comment);

        return $comment->getId();
    }
}

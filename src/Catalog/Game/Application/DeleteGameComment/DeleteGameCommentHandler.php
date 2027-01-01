<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\DeleteGameComment;

use App\Catalog\Game\Domain\Exception\AccessDenied;
use App\Catalog\Game\Domain\Exception\CommentNotFound;
use App\Catalog\Game\Domain\Repository\GameCommentRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final class DeleteGameCommentHandler
{
    public function __construct(
        private readonly GameCommentRepositoryInterface $comments,
    ) {
    }

    public function __invoke(DeleteGameCommentCommand $command): void
    {
        $comment = $this->comments->findById($command->commentId) ?? throw new CommentNotFound();
        if ($comment->getGame()->getSlug() !== $command->slug) {
            throw new CommentNotFound();
        }

        if (!$command->isAdmin && !$comment->getAuthor()->getId()->equals($command->userId)) {
            throw new AccessDenied('Nie możesz usunąć tego komentarza.');
        }

        $this->comments->remove($comment);
    }
}

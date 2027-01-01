<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\ListGameComments;

use App\Catalog\Game\Domain\Entity\GameComment;

final readonly class GameCommentDto
{
    public function __construct(
        public string $id,
        public string $authorId,
        public string $authorEmail,
        public string $content,
        public string $createdAt,
        public string $createdAtDisplay,
    ) {
    }

    public static function fromEntity(GameComment $comment): self
    {
        return new self(
            $comment->getId()->toRfc4122(),
            $comment->getAuthor()->getId()->toRfc4122(),
            $comment->getAuthor()->getEmail(),
            $comment->getContent(),
            $comment->getCreatedAt()->format(DATE_ATOM),
            $comment->getCreatedAt()->format('d.m.Y H:i'),
        );
    }
}

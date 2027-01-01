<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\DeleteGameComment;

use Symfony\Component\Uid\Uuid;

final readonly class DeleteGameCommentCommand
{
    public function __construct(
        public string $slug,
        public Uuid $commentId,
        public Uuid $userId,
        public bool $isAdmin = false,
    ) {
    }
}

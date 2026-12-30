<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\DeleteGame;

use Symfony\Component\Uid\Uuid;

final class DeleteGameCommand
{
    public function __construct(
        public readonly Uuid $id,
        public readonly ?Uuid $actorId,
        public readonly bool $isAdmin,
    ) {
    }
}

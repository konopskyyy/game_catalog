<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\UpdateGame;

use App\Catalog\Game\Application\Common\GameInput;
use Symfony\Component\Uid\Uuid;

final class UpdateGameCommand extends GameInput
{
    public function __construct(
        public readonly Uuid $id,
        public readonly ?Uuid $actorId,
        public readonly bool $isAdmin,
        mixed ...$fields,
    ) {
        parent::__construct(...$fields);
    }
}

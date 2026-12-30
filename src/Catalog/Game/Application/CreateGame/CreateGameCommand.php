<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\CreateGame;

use App\Catalog\Game\Application\Common\GameInput;
use Symfony\Component\Uid\Uuid;

final class CreateGameCommand extends GameInput
{
    public function __construct(
        public readonly Uuid $ownerId,
        mixed ...$fields,
    ) {
        parent::__construct(...$fields);
    }
}

<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\ListPanelGames;

use Symfony\Component\Uid\Uuid;

final class ListPanelGamesQuery
{
    public function __construct(public readonly ?Uuid $ownerId = null)
    {
    }
}

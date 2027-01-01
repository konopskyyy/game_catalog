<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\ListPanelGames;

use App\Catalog\Dictionary\Application\Common\TypeLabelResolver;
use App\Catalog\Game\Application\Common\GameDto;
use App\Catalog\Game\Domain\Entity\Game;
use App\Catalog\Game\Domain\Repository\GameRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final class ListPanelGamesHandler
{
    public function __construct(
        private readonly GameRepositoryInterface $games,
        private readonly TypeLabelResolver $labels,
    ) {
    }

    /**
     * @return list<GameDto>
     */
    public function __invoke(ListPanelGamesQuery $query): array
    {
        return array_map(fn (Game $game): GameDto => GameDto::fromGame($game, $this->labels), $this->games->findForPanel($query->ownerId));
    }
}

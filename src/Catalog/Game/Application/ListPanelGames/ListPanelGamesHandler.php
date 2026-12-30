<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\ListPanelGames;

use App\Catalog\Game\Application\Common\GameDto;
use App\Catalog\Game\Domain\Repository\GameRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final class ListPanelGamesHandler
{
    public function __construct(private readonly GameRepositoryInterface $games)
    {
    }

    /**
     * @return list<GameDto>
     */
    public function __invoke(ListPanelGamesQuery $query): array
    {
        return array_map(GameDto::fromGame(...), $this->games->findForPanel($query->ownerId));
    }
}

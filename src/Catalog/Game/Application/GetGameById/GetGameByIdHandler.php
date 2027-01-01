<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\GetGameById;

use App\Catalog\Dictionary\Application\Common\TypeLabelResolver;
use App\Catalog\Game\Application\Common\GameDto;
use App\Catalog\Game\Domain\Repository\GameRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final class GetGameByIdHandler
{
    public function __construct(
        private readonly GameRepositoryInterface $games,
        private readonly TypeLabelResolver $labels,
    ) {
    }

    public function __invoke(GetGameByIdQuery $query): ?GameDto
    {
        $game = $this->games->findById($query->id);

        return $game ? GameDto::fromGame($game, $this->labels) : null;
    }
}

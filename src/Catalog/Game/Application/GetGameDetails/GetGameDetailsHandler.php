<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\GetGameDetails;

use App\Catalog\Game\Domain\Repository\GameRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final class GetGameDetailsHandler
{
    public function __construct(private readonly GameRepositoryInterface $games)
    {
    }

    public function __invoke(GetGameDetailsQuery $query): ?array
    {
        $game = $this->games->findBySlug($query->slug);

        return $game ? ['game' => $game, 'related' => $this->games->findRelated($game)] : null;
    }
}

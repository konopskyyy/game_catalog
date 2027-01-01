<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\ListGameComments;

use App\Catalog\Game\Domain\Repository\GameCommentRepositoryInterface;
use App\Catalog\Game\Domain\Repository\GameRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final class ListGameCommentsHandler
{
    public function __construct(
        private readonly GameRepositoryInterface $games,
        private readonly GameCommentRepositoryInterface $comments,
    ) {
    }

    /**
     * @return list<GameCommentDto>
     */
    public function __invoke(ListGameCommentsQuery $query): array
    {
        $game = $this->games->findBySlug($query->slug);
        if (null === $game) {
            return [];
        }

        return array_map(GameCommentDto::fromEntity(...), $this->comments->findForGame($game));
    }
}

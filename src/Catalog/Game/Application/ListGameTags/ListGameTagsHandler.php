<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\ListGameTags;

use App\Catalog\Game\Domain\Repository\GameRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final class ListGameTagsHandler
{
    public function __construct(private readonly GameRepositoryInterface $games)
    {
    }

    /**
     * @return list<string>
     */
    public function __invoke(ListGameTagsQuery $query): array
    {
        return $this->games->findTags();
    }
}

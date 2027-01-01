<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\ListGameReports;

use App\Catalog\Game\Domain\Repository\GameReportRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final class ListGameReportsHandler
{
    public function __construct(
        private readonly GameReportRepositoryInterface $reports,
    ) {
    }

    /**
     * @return list<GameReportDto>
     */
    public function __invoke(ListGameReportsQuery $query): array
    {
        return array_map(GameReportDto::fromEntity(...), $this->reports->findAll());
    }
}

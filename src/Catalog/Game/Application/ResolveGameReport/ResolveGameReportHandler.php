<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\ResolveGameReport;

use App\Catalog\Game\Domain\Exception\AccessDenied;
use App\Catalog\Game\Domain\Exception\ReportNotFound;
use App\Catalog\Game\Domain\Repository\GameReportRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final class ResolveGameReportHandler
{
    public function __construct(
        private readonly GameReportRepositoryInterface $reports,
    ) {
    }

    public function __invoke(ResolveGameReportCommand $command): void
    {
        if (!$command->isAdmin) {
            throw new AccessDenied('Tylko administrator może obsłużyć zgłoszenie.');
        }

        $report = $this->reports->findById($command->reportId) ?? throw new ReportNotFound();
        if (!$report->isResolved()) {
            $report->resolve(new \DateTimeImmutable());
            $this->reports->save($report);
        }
    }
}

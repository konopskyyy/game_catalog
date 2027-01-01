<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\ListGameReports;

use App\Catalog\Game\Domain\Entity\GameReport;

final readonly class GameReportDto
{
    public function __construct(
        public string $id,
        public string $gameSlug,
        public string $gameTitle,
        public string $reason,
        public string $reasonLabel,
        public string $description,
        public string $contactEmail,
        public ?string $reporterEmail,
        public bool $resolved,
        public string $createdAtDisplay,
    ) {
    }

    public static function fromEntity(GameReport $report): self
    {
        return new self(
            $report->getId()->toRfc4122(),
            $report->getGame()->getSlug(),
            $report->getGame()->getTitle(),
            $report->getReason(),
            $report->getReasonLabel(),
            $report->getDescription(),
            $report->getContactEmail(),
            $report->getReporter()?->getEmail(),
            $report->isResolved(),
            $report->getCreatedAt()->format('d.m.Y H:i'),
        );
    }
}

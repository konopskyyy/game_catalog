<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\ResolveGameReport;

use Symfony\Component\Uid\Uuid;

final readonly class ResolveGameReportCommand
{
    public function __construct(
        public Uuid $reportId,
        public bool $isAdmin,
    ) {
    }
}

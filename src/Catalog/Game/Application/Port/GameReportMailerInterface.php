<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\Port;

use App\Catalog\Game\Domain\Entity\GameReport;

interface GameReportMailerInterface
{
    public function send(GameReport $report): void;
}

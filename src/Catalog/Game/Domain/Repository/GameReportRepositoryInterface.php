<?php

declare(strict_types=1);

namespace App\Catalog\Game\Domain\Repository;

use App\Catalog\Game\Domain\Entity\GameReport;
use Symfony\Component\Uid\Uuid;

interface GameReportRepositoryInterface
{
    /**
     * @return list<GameReport>
     */
    public function findAll(): array;

    public function findById(Uuid $id): ?GameReport;

    public function save(GameReport $report): void;
}

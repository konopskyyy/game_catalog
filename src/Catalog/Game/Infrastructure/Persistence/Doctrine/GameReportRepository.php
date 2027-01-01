<?php

declare(strict_types=1);

namespace App\Catalog\Game\Infrastructure\Persistence\Doctrine;

use App\Catalog\Game\Domain\Entity\GameReport;
use App\Catalog\Game\Domain\Repository\GameReportRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<GameReport>
 */
class GameReportRepository extends ServiceEntityRepository implements GameReportRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GameReport::class);
    }

    #[\Override]
    public function findAll(): array
    {
        return $this->findBy([], ['createdAt' => 'DESC']);
    }

    #[\Override]
    public function findById(Uuid $id): ?GameReport
    {
        return $this->find($id);
    }

    #[\Override]
    public function save(GameReport $report): void
    {
        $this->getEntityManager()->persist($report);
        $this->getEntityManager()->flush();
    }
}

<?php

declare(strict_types=1);

namespace App\Catalog\Game\Infrastructure\Persistence\Doctrine;

use App\Auth\Domain\Entity\User;
use App\Catalog\Game\Domain\Entity\Game;
use App\Catalog\Game\Domain\Entity\GameRating;
use App\Catalog\Game\Domain\Repository\GameRatingRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Types\UuidType;

/**
 * @extends ServiceEntityRepository<GameRating>
 */
class GameRatingRepository extends ServiceEntityRepository implements GameRatingRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GameRating::class);
    }

    #[\Override]
    public function findByGameAndUser(Game $game, User $user): ?GameRating
    {
        return $this->findOneBy(['game' => $game, 'user' => $user]);
    }

    #[\Override]
    public function summaryForGame(Game $game): array
    {
        /** @var array{average: string|float|int|null, total: int|string} $row */
        $row = $this->createQueryBuilder('r')
            ->select('AVG(r.value) AS average', 'COUNT(r.id) AS total')
            ->andWhere('r.game = :game')
            ->setParameter('game', $game->getId(), UuidType::NAME)
            ->getQuery()
            ->getSingleResult();

        return [
            'average' => null === $row['average'] ? null : round((float) $row['average'], 1),
            'count' => (int) $row['total'],
        ];
    }

    #[\Override]
    public function save(GameRating $rating): void
    {
        $this->getEntityManager()->persist($rating);
        $this->getEntityManager()->flush();
    }
}

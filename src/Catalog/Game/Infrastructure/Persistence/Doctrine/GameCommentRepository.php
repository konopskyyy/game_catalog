<?php

declare(strict_types=1);

namespace App\Catalog\Game\Infrastructure\Persistence\Doctrine;

use App\Catalog\Game\Domain\Entity\Game;
use App\Catalog\Game\Domain\Entity\GameComment;
use App\Catalog\Game\Domain\Repository\GameCommentRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<GameComment>
 */
class GameCommentRepository extends ServiceEntityRepository implements GameCommentRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GameComment::class);
    }

    #[\Override]
    public function findForGame(Game $game): array
    {
        return $this->findBy(['game' => $game], ['createdAt' => 'ASC']);
    }

    #[\Override]
    public function findById(Uuid $id): ?GameComment
    {
        return $this->find($id);
    }

    #[\Override]
    public function save(GameComment $comment): void
    {
        $this->getEntityManager()->persist($comment);
        $this->getEntityManager()->flush();
    }

    #[\Override]
    public function remove(GameComment $comment): void
    {
        $this->getEntityManager()->remove($comment);
        $this->getEntityManager()->flush();
    }
}

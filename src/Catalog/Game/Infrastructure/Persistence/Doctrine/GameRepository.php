<?php

declare(strict_types=1);

namespace App\Catalog\Game\Infrastructure\Persistence\Doctrine;

use App\Catalog\Dictionary\Domain\Repository\TypeUsageInterface;
use App\Catalog\Game\Domain\Entity\Game;
use App\Catalog\Game\Domain\Repository\GameRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<Game>
 */
class GameRepository extends ServiceEntityRepository implements GameRepositoryInterface, TypeUsageInterface
{
    public const PER_PAGE = 9;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Game::class);
    }

    /**
     * Zwraca spaginowaną listę gier pasujących do filtrów.
     * Zwraca tablicę [items: list<Game>, total: int, page: int, pages: int].
     *
     * @return array{items: list<Game>, total: int, page: int, pages: int}
     */
    #[\Override]
    public function searchCatalog(string $q = '', string $type = '', string $sort = 'featured', int $page = 1): array
    {
        $q = trim($q);
        $type = mb_strtolower(trim($type));
        $page = max(1, $page);
        $perPage = self::PER_PAGE;

        $qb = $this->createQueryBuilder('g');

        if ('' !== $q) {
            $qb->andWhere('LOWER(g.title) LIKE :q OR LOWER(g.tagline) LIKE :q OR LOWER(g.description) LIKE :q OR LOWER(g.developer) LIKE :q')
                ->setParameter('q', '%'.mb_strtolower($q).'%');
        }

        if ('' !== $type) {
            $qb->andWhere('CAST_TEXT(g.types) LIKE :type')
                ->setParameter('type', self::typePattern($type));
        }

        $countQb = clone $qb;
        $total = (int) $countQb
            ->select('COUNT(g.id)')
            ->resetDQLPart('orderBy')
            ->getQuery()
            ->getSingleScalarResult();

        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);

        match ($sort) {
            'newest' => $qb->orderBy('g.releaseDate', 'DESC')->addOrderBy('g.title', 'ASC'),
            'oldest' => $qb->orderBy('g.releaseDate', 'ASC')->addOrderBy('g.title', 'ASC'),
            'title' => $qb->orderBy('g.title', 'ASC'),
            default => $qb->orderBy('g.featured', 'DESC')->addOrderBy('g.releaseDate', 'DESC')->addOrderBy('g.title', 'ASC'),
        };

        $qb->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);

        /** @var list<Game> $items */
        $items = $qb->getQuery()->getResult();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    /**
     * Liczba gier dla każdego typu (do paska filtrów).
     *
     * @return array<string, int>
     */
    #[\Override]
    public function countByType(): array
    {
        $rows = $this->createQueryBuilder('g')->select('g.types')->getQuery()->getArrayResult();

        return array_count_values(array_merge([], ...array_column($rows, 'types')));
    }

    #[\Override]
    public function findTags(): array
    {
        $rows = $this->createQueryBuilder('g')->select('g.tags')->getQuery()->getArrayResult();
        $tags = array_values(array_unique(array_merge([], ...array_column($rows, 'tags'))));
        usort($tags, strnatcasecmp(...));

        return $tags;
    }

    /**
     * Podobne gry (co najmniej jeden wspólny typ) na stronę szczegółów.
     *
     * @return list<Game>
     */
    #[\Override]
    public function findRelated(Game $game, int $limit = 3): array
    {
        if ([] === $game->getTypes()) {
            return [];
        }

        $qb = $this->createQueryBuilder('g');
        $sharesType = [];
        foreach ($game->getTypes() as $i => $type) {
            $sharesType[] = 'CAST_TEXT(g.types) LIKE :type'.$i;
            $qb->setParameter('type'.$i, self::typePattern($type));
        }

        return $qb->andWhere($qb->expr()->orX(...$sharesType))
            ->andWhere('g.id != :id')
            ->setParameter('id', $game->getId(), UuidType::NAME)
            ->orderBy('g.featured', 'DESC')
            ->addOrderBy('g.releaseDate', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    #[\Override]
    public function findById(Uuid $id): ?Game
    {
        return $this->find($id);
    }

    #[\Override]
    public function findBySlug(string $slug): ?Game
    {
        return $this->findOneBy(['slug' => $slug]);
    }

    #[\Override]
    public function slugExists(string $slug, ?Uuid $exceptId = null): bool
    {
        $game = $this->findBySlug($slug);

        return null !== $game && !$game->getId()->equals($exceptId);
    }

    #[\Override]
    public function isTypeUsed(string $type): bool
    {
        return (bool) $this->createQueryBuilder('g')
            ->select('COUNT(g.id)')
            ->andWhere('CAST_TEXT(g.types) LIKE :type')
            ->setParameter('type', self::typePattern($type))
            ->getQuery()
            ->getSingleScalarResult();
    }

    #[\Override]
    public function findForPanel(?Uuid $ownerId): array
    {
        return $this->findBy(null === $ownerId ? [] : ['owner' => $ownerId], ['title' => 'ASC']);
    }

    #[\Override]
    public function save(Game $game): void
    {
        $this->getEntityManager()->persist($game);
        $this->getEntityManager()->flush();
    }

    #[\Override]
    public function remove(Game $game): void
    {
        $this->getEntityManager()->remove($game);
        $this->getEntityManager()->flush();
    }

    private static function typePattern(string $type): string
    {
        // Quotes make the match exact. LIKE wildcards from the URL are escaped.
        return '%"'.addcslashes($type, '%_\\').'"%';
    }
}

<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Game>
 */
class GameRepository extends ServiceEntityRepository
{
    public const PER_PAGE = 9;

    /** Whitelista sortowań — nigdy nie wstawiaj surowego parametru użytkownika do orderBy(). */
    public const SORTS = [
        'featured' => 'Polecane',
        'newest' => 'Najnowsze premiery',
        'oldest' => 'Najstarsze premiery',
        'title' => 'Tytuł A–Z',
    ];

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
    public function searchCatalog(string $q = '', string $genre = '', string $sort = 'featured', int $page = 1): array
    {
        $q = trim($q);
        $genre = trim($genre);
        $page = max(1, $page);
        $perPage = self::PER_PAGE;

        $qb = $this->createQueryBuilder('g');

        if ('' !== $q) {
            $qb->andWhere('LOWER(g.title) LIKE :q OR LOWER(g.tagline) LIKE :q OR LOWER(g.description) LIKE :q OR LOWER(g.developer) LIKE :q')
                ->setParameter('q', '%'.mb_strtolower($q).'%');
        }

        if ('' !== $genre) {
            $qb->andWhere('g.genre = :genre')
                ->setParameter('genre', $genre);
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
     * Lista gatunków wraz z liczbą gier (do paska filtrów).
     *
     * @return list<array{genre: string, count: int}>
     */
    public function findGenresWithCounts(): array
    {
        $rows = $this->createQueryBuilder('g')
            ->select('g.genre AS genre, COUNT(g.id) AS total')
            ->groupBy('g.genre')
            ->orderBy('g.genre', 'ASC')
            ->getQuery()
            ->getResult();

        return array_map(
            static fn (array $row): array => ['genre' => (string) $row['genre'], 'count' => (int) $row['total']],
            $rows,
        );
    }

    /**
     * Podobne gry (ten sam gatunek) na stronę szczegółów.
     *
     * @return list<Game>
     */
    public function findRelated(Game $game, int $limit = 3): array
    {
        return $this->createQueryBuilder('g')
            ->andWhere('g.genre = :genre')
            ->andWhere('g.id != :id')
            ->setParameter('genre', $game->getGenre())
            ->setParameter('id', $game->getId())
            ->orderBy('g.featured', 'DESC')
            ->addOrderBy('g.releaseDate', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}

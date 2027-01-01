<?php

declare(strict_types=1);

namespace App\Catalog\Game\Domain\Repository;

use App\Catalog\Game\Domain\Entity\Game;
use Symfony\Component\Uid\Uuid;

interface GameRepositoryInterface
{
    /**
     * @return array{items: list<Game>, total: int, page: int, pages: int}
     */
    public function searchCatalog(string $q = '', string $type = '', string $sort = 'featured', int $page = 1): array;

    /**
     * @return array<string, int>
     */
    public function countByType(): array;

    /**
     * @return list<string> every tag used by a game, without duplicates, in alphabetical order
     */
    public function findTags(): array;

    /**
     * @return list<Game>
     */
    public function findRelated(Game $game, int $limit = 3): array;

    public function findById(Uuid $id): ?Game;

    public function findBySlug(string $slug): ?Game;

    public function slugExists(string $slug, ?Uuid $exceptId = null): bool;

    /**
     * @return list<Game>
     */
    public function findForPanel(?Uuid $ownerId): array;

    public function save(Game $game): void;

    public function remove(Game $game): void;
}

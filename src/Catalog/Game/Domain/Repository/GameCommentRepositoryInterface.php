<?php

declare(strict_types=1);

namespace App\Catalog\Game\Domain\Repository;

use App\Catalog\Game\Domain\Entity\Game;
use App\Catalog\Game\Domain\Entity\GameComment;
use Symfony\Component\Uid\Uuid;

interface GameCommentRepositoryInterface
{
    /**
     * @return list<GameComment>
     */
    public function findForGame(Game $game): array;

    public function findById(Uuid $id): ?GameComment;

    public function save(GameComment $comment): void;

    public function remove(GameComment $comment): void;
}

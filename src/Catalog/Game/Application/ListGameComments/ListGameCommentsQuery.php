<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\ListGameComments;

final readonly class ListGameCommentsQuery
{
    public function __construct(
        public string $slug,
    ) {
    }
}

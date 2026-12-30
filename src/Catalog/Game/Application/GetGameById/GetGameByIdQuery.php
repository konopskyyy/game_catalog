<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\GetGameById;

use Symfony\Component\Uid\Uuid;

final class GetGameByIdQuery
{
    public function __construct(public readonly Uuid $id)
    {
    }
}

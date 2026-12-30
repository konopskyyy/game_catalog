<?php

declare(strict_types=1);

namespace App\Auth\Application\GetUserIdByEmail;

use App\Auth\Domain\Repository\UserRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Uid\Uuid;

#[AsMessageHandler(bus: 'query.bus')]
final class GetUserIdByEmailHandler
{
    public function __construct(private readonly UserRepositoryInterface $users)
    {
    }

    public function __invoke(GetUserIdByEmailQuery $query): ?Uuid
    {
        return $this->users->findOneByEmail($query->email)?->getId();
    }
}

<?php

declare(strict_types=1);

namespace App\Auth\Domain\Repository;

use App\Auth\Domain\Entity\User;
use Symfony\Component\Uid\Uuid;

interface UserRepositoryInterface
{
    public function findOneByEmail(string $email): ?User;

    public function findById(Uuid $id): ?User;

    public function findByActivationToken(string $token): ?User;

    public function save(User $user): void;
}

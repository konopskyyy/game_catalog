<?php

declare(strict_types=1);

namespace App\Newsletter\Domain\Repository;

use App\Newsletter\Domain\Entity\Subscriber;

interface SubscriberRepositoryInterface
{
    public function findByEmail(string $email): ?Subscriber;

    public function findByToken(string $token): ?Subscriber;

    public function save(Subscriber $subscriber): void;

    public function remove(Subscriber $subscriber): void;
}

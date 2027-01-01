<?php

declare(strict_types=1);

namespace App\Auth\Application\Port;

use App\Auth\Domain\Entity\User;

interface ActivationMailerInterface
{
    public function sendActivation(User $user, string $token): void;
}

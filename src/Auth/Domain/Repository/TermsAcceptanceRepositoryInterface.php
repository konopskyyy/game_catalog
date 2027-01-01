<?php

declare(strict_types=1);

namespace App\Auth\Domain\Repository;

use App\Auth\Domain\Entity\TermsAcceptance;
use App\Auth\Domain\Entity\User;

interface TermsAcceptanceRepositoryInterface
{
    public function save(TermsAcceptance $acceptance): void;

    /**
     * @return list<TermsAcceptance> the oldest first
     */
    public function findByUser(User $user): array;
}

<?php

declare(strict_types=1);

namespace App\Auth\Infrastructure\Persistence\Doctrine;

use App\Auth\Domain\Entity\TermsAcceptance;
use App\Auth\Domain\Entity\User;
use App\Auth\Domain\Repository\TermsAcceptanceRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TermsAcceptance>
 */
class TermsAcceptanceRepository extends ServiceEntityRepository implements TermsAcceptanceRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TermsAcceptance::class);
    }

    #[\Override]
    public function save(TermsAcceptance $acceptance): void
    {
        $this->getEntityManager()->persist($acceptance);
        $this->getEntityManager()->flush();
    }

    #[\Override]
    public function findByUser(User $user): array
    {
        return $this->findBy(['user' => $user], ['id' => 'ASC']);
    }
}

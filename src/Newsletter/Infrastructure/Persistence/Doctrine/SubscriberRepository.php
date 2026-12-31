<?php

declare(strict_types=1);

namespace App\Newsletter\Infrastructure\Persistence\Doctrine;

use App\Newsletter\Domain\Entity\Subscriber;
use App\Newsletter\Domain\Repository\SubscriberRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Subscriber>
 */
class SubscriberRepository extends ServiceEntityRepository implements SubscriberRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Subscriber::class);
    }

    #[\Override]
    public function findByEmail(string $email): ?Subscriber
    {
        return $this->findOneBy(['email' => $email]);
    }

    #[\Override]
    public function findByToken(string $token): ?Subscriber
    {
        return $this->findOneBy(['token' => $token]);
    }

    #[\Override]
    public function save(Subscriber $subscriber): void
    {
        $this->getEntityManager()->persist($subscriber);
        $this->getEntityManager()->flush();
    }

    #[\Override]
    public function remove(Subscriber $subscriber): void
    {
        $this->getEntityManager()->remove($subscriber);
        $this->getEntityManager()->flush();
    }
}

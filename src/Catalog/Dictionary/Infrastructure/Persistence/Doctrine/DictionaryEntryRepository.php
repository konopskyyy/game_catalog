<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Infrastructure\Persistence\Doctrine;

use App\Catalog\Dictionary\Domain\Entity\DictionaryEntry;
use App\Catalog\Dictionary\Domain\Repository\DictionaryEntryRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<DictionaryEntry>
 */
class DictionaryEntryRepository extends ServiceEntityRepository implements DictionaryEntryRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DictionaryEntry::class);
    }

    #[\Override]
    public function findValues(string $key): array
    {
        return $this->createQueryBuilder('d')
            ->select('d.value')
            ->andWhere('d.key = :key')
            ->setParameter('key', $key)
            ->orderBy('d.value', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();
    }

    #[\Override]
    public function findByKey(string $key): array
    {
        return $this->findBy(['key' => $key], ['value' => 'ASC']);
    }

    #[\Override]
    public function findById(Uuid $id): ?DictionaryEntry
    {
        return $this->find($id);
    }

    #[\Override]
    public function exists(string $key, string $value): bool
    {
        return $this->count(['key' => $key, 'value' => $value]) > 0;
    }

    #[\Override]
    public function save(DictionaryEntry $entry): void
    {
        $this->getEntityManager()->persist($entry);
        $this->getEntityManager()->flush();
    }

    #[\Override]
    public function remove(DictionaryEntry $entry): void
    {
        $this->getEntityManager()->remove($entry);
        $this->getEntityManager()->flush();
    }
}

<?php

declare(strict_types=1);

namespace App\Legal\Infrastructure\Persistence\Doctrine;

use App\Legal\Domain\Entity\LegalDocument;
use App\Legal\Domain\Repository\LegalDocumentRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<LegalDocument>
 */
class LegalDocumentRepository extends ServiceEntityRepository implements LegalDocumentRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LegalDocument::class);
    }

    #[\Override]
    public function findPublished(): array
    {
        return $this->findBy(['published' => true], ['sortOrder' => 'ASC', 'title' => 'ASC']);
    }

    #[\Override]
    public function findPublishedBySlug(string $slug): ?LegalDocument
    {
        return $this->findOneBy(['slug' => $slug, 'published' => true]);
    }
}

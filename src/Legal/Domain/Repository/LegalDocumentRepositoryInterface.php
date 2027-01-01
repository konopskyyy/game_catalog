<?php

declare(strict_types=1);

namespace App\Legal\Domain\Repository;

use App\Legal\Domain\Entity\LegalDocument;

interface LegalDocumentRepositoryInterface
{
    /**
     * @return list<LegalDocument>
     */
    public function findPublished(): array;

    public function findPublishedBySlug(string $slug): ?LegalDocument;
}

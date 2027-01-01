<?php

declare(strict_types=1);

namespace App\Legal\Infrastructure;

use App\Legal\Domain\Repository\LegalDocumentRepositoryInterface;
use App\Shared\Application\Port\TermsDto;
use App\Shared\Application\Port\TermsProviderInterface;

final class TermsProvider implements TermsProviderInterface
{
    public function __construct(private readonly LegalDocumentRepositoryInterface $documents)
    {
    }

    #[\Override]
    public function current(string $slug): ?TermsDto
    {
        $document = $this->documents->findPublishedBySlug($slug);

        return null === $document ? null : new TermsDto($document->getSlug(), $document->getTitle(), $document->getContent());
    }
}

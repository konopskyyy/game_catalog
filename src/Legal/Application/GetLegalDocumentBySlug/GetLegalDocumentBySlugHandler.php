<?php

declare(strict_types=1);

namespace App\Legal\Application\GetLegalDocumentBySlug;

use App\Legal\Application\ListLegalDocuments\LegalDocumentDto;
use App\Legal\Domain\Repository\LegalDocumentRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final class GetLegalDocumentBySlugHandler
{
    public function __construct(private readonly LegalDocumentRepositoryInterface $documents)
    {
    }

    public function __invoke(GetLegalDocumentBySlugQuery $query): ?LegalDocumentDto
    {
        $document = $this->documents->findPublishedBySlug($query->slug);

        return null === $document ? null : LegalDocumentDto::fromEntity($document);
    }
}

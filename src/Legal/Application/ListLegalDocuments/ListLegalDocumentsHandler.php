<?php

declare(strict_types=1);

namespace App\Legal\Application\ListLegalDocuments;

use App\Legal\Domain\Repository\LegalDocumentRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final class ListLegalDocumentsHandler
{
    public function __construct(private readonly LegalDocumentRepositoryInterface $documents)
    {
    }

    /**
     * @return list<LegalDocumentDto>
     */
    public function __invoke(ListLegalDocumentsQuery $query): array
    {
        return array_map(LegalDocumentDto::fromEntity(...), $this->documents->findPublished());
    }
}

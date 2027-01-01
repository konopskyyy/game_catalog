<?php

declare(strict_types=1);

namespace App\Legal\Presentation;

use App\Legal\Application\ListLegalDocuments\LegalDocumentDto;
use App\Legal\Application\ListLegalDocuments\ListLegalDocumentsQuery;
use App\Shared\Application\Port\FooterDocumentsProviderInterface;
use App\Shared\Application\Port\QueryBusInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class FooterDocumentsProvider implements FooterDocumentsProviderInterface
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly UrlGeneratorInterface $urls,
    ) {
    }

    #[\Override]
    public function documents(): array
    {
        /** @var list<LegalDocumentDto> $documents */
        $documents = $this->queries->ask(new ListLegalDocumentsQuery());

        return array_map(fn (LegalDocumentDto $document): array => [
            'slug' => $document->slug,
            'title' => $document->title,
            'url' => $this->urls->generate('legal_document', ['slug' => $document->slug]),
            'paragraphs' => $document->paragraphs(),
        ], $documents);
    }
}

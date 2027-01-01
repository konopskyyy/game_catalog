<?php

declare(strict_types=1);

namespace App\Legal\Application\ListLegalDocuments;

use App\Legal\Domain\Entity\LegalDocument;

final readonly class LegalDocumentDto
{
    public function __construct(
        public string $id,
        public string $slug,
        public string $title,
        public string $content,
        public int $sortOrder,
        public bool $published,
    ) {
    }

    public static function fromEntity(LegalDocument $document): self
    {
        return new self(
            $document->getId()->toRfc4122(),
            $document->getSlug(),
            $document->getTitle(),
            $document->getContent(),
            $document->getSortOrder(),
            $document->isPublished(),
        );
    }

    /**
     * @return list<string>
     */
    public function paragraphs(): array
    {
        return array_values(array_filter(
            array_map(trim(...), preg_split('/\R{2,}/', $this->content) ?: []),
            static fn (string $paragraph): bool => '' !== $paragraph,
        ));
    }
}

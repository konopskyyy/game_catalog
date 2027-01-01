<?php

declare(strict_types=1);

namespace App\Blog\Domain\Model;

final readonly class BlogArticle
{
    public function __construct(
        public string $slug,
        public string $title,
        public string $excerpt,
        public \DateTimeImmutable $publishedAt,
        public string $content,
    ) {
    }

    /**
     * @return list<string>
     */
    public function paragraphs(): array
    {
        $paragraphs = preg_split('/\R{2,}/', trim($this->content)) ?: [];
        $paragraphs = array_map(trim(...), $paragraphs);

        return array_values(array_filter($paragraphs, static fn (string $paragraph): bool => '' !== $paragraph));
    }
}

<?php

declare(strict_types=1);

namespace App\Blog\Application\GetBlogArticleBySlug;

final readonly class BlogArticleDto
{
    /**
     * @param list<string> $paragraphs
     */
    public function __construct(
        public string $slug,
        public string $title,
        public string $publishedAt,
        public array $paragraphs,
    ) {
    }
}

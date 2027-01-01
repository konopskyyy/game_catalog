<?php

declare(strict_types=1);

namespace App\Blog\Application\ListBlogArticles;

final readonly class BlogArticleSummaryDto
{
    public function __construct(
        public string $slug,
        public string $title,
        public string $excerpt,
        public string $publishedAt,
    ) {
    }
}

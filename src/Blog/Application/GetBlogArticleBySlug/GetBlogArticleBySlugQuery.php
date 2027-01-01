<?php

declare(strict_types=1);

namespace App\Blog\Application\GetBlogArticleBySlug;

final class GetBlogArticleBySlugQuery
{
    public function __construct(public readonly string $slug)
    {
    }
}

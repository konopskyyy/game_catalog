<?php

declare(strict_types=1);

namespace App\Blog\Domain\Repository;

use App\Blog\Domain\Model\BlogArticle;

interface BlogArticleRepositoryInterface
{
    /**
     * @return list<BlogArticle>
     */
    public function findAll(): array;

    public function findBySlug(string $slug): ?BlogArticle;
}

<?php

declare(strict_types=1);

namespace App\Blog\Application\ListBlogArticles;

use App\Blog\Domain\Repository\BlogArticleRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final class ListBlogArticlesHandler
{
    public function __construct(private readonly BlogArticleRepositoryInterface $articles)
    {
    }

    /**
     * @return list<BlogArticleSummaryDto>
     */
    public function __invoke(ListBlogArticlesQuery $query): array
    {
        return array_map(
            static fn ($article): BlogArticleSummaryDto => new BlogArticleSummaryDto(
                $article->slug,
                $article->title,
                $article->excerpt,
                $article->publishedAt->format('Y-m-d'),
            ),
            $this->articles->findAll(),
        );
    }
}

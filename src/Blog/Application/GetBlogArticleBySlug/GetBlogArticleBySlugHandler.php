<?php

declare(strict_types=1);

namespace App\Blog\Application\GetBlogArticleBySlug;

use App\Blog\Domain\Repository\BlogArticleRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final class GetBlogArticleBySlugHandler
{
    public function __construct(private readonly BlogArticleRepositoryInterface $articles)
    {
    }

    public function __invoke(GetBlogArticleBySlugQuery $query): ?BlogArticleDto
    {
        $article = $this->articles->findBySlug($query->slug);

        if (null === $article) {
            return null;
        }

        return new BlogArticleDto(
            $article->slug,
            $article->title,
            $article->publishedAt->format('Y-m-d'),
            $article->paragraphs(),
        );
    }
}

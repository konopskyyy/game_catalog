<?php

declare(strict_types=1);

namespace App\Blog\Presentation\Controller;

use App\Blog\Application\GetBlogArticleBySlug\BlogArticleDto;
use App\Blog\Application\GetBlogArticleBySlug\GetBlogArticleBySlugQuery;
use App\Blog\Application\ListBlogArticles\BlogArticleSummaryDto;
use App\Blog\Application\ListBlogArticles\ListBlogArticlesQuery;
use App\Shared\Application\Port\QueryBusInterface;
use App\Shared\Presentation\LayoutProps;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class BlogController extends AbstractController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly LayoutProps $layout,
        private readonly UrlGeneratorInterface $urls,
    ) {
    }

    #[Route('/blog', name: 'blog_index', methods: ['GET'])]
    public function index(): Response
    {
        /** @var list<BlogArticleSummaryDto> $articles */
        $articles = $this->queries->ask(new ListBlogArticlesQuery());

        return $this->render('app.html.twig', [
            'component' => 'Blog',
            'props' => $this->layout->build('Blog — Poziom Jeden') + [
                'articles' => array_map(fn (BlogArticleSummaryDto $article): array => [
                    'slug' => $article->slug,
                    'title' => $article->title,
                    'excerpt' => $article->excerpt,
                    'publishedAtDisplay' => (new \DateTimeImmutable($article->publishedAt))->format('d.m.Y'),
                    'url' => $this->urls->generate('blog_show', ['slug' => $article->slug]),
                ], $articles),
            ],
        ]);
    }

    #[Route('/blog/{slug}', name: 'blog_show', requirements: ['slug' => '[a-z0-9-]+'], methods: ['GET'])]
    public function show(string $slug): Response
    {
        $article = $this->queries->ask(new GetBlogArticleBySlugQuery($slug));
        if (!$article instanceof BlogArticleDto) {
            throw $this->createNotFoundException('Nie znaleziono artykułu.');
        }

        return $this->render('app.html.twig', [
            'component' => 'BlogPost',
            'props' => $this->layout->build($article->title.' — Poziom Jeden') + [
                'article' => [
                    'slug' => $article->slug,
                    'title' => $article->title,
                    'publishedAtDisplay' => (new \DateTimeImmutable($article->publishedAt))->format('d.m.Y'),
                    'paragraphs' => $article->paragraphs,
                ],
            ],
        ]);
    }
}

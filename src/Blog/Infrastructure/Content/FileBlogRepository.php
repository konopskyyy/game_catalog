<?php

declare(strict_types=1);

namespace App\Blog\Infrastructure\Content;

use App\Blog\Domain\Model\BlogArticle;
use App\Blog\Domain\Repository\BlogArticleRepositoryInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Yaml\Yaml;

/**
 * Each article is one Markdown file with a YAML front matter header in content/blog.
 */
final class FileBlogRepository implements BlogArticleRepositoryInterface
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/content/blog')]
        private readonly string $directory,
    ) {
    }

    #[\Override]
    public function findAll(): array
    {
        if (!is_dir($this->directory)) {
            return [];
        }

        $articles = [];
        foreach (scandir($this->directory) ?: [] as $name) {
            if (!str_ends_with($name, '.md')) {
                continue;
            }

            $slug = basename($name, '.md');
            if (!self::isValidSlug($slug)) {
                continue;
            }

            $path = $this->directory.'/'.$name;
            if (!is_file($path)) {
                continue;
            }

            $article = $this->read($slug, $path);
            if (null !== $article) {
                $articles[] = $article;
            }
        }

        usort(
            $articles,
            static fn (BlogArticle $left, BlogArticle $right): int => $right->publishedAt <=> $left->publishedAt ?: strcmp($left->title, $right->title),
        );

        return $articles;
    }

    #[\Override]
    public function findBySlug(string $slug): ?BlogArticle
    {
        if (!self::isValidSlug($slug)) {
            return null;
        }

        $path = $this->directory.'/'.$slug.'.md';

        return is_file($path) ? $this->read($slug, $path) : null;
    }

    private static function isValidSlug(string $slug): bool
    {
        return 1 === preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug);
    }

    private function read(string $slug, string $path): ?BlogArticle
    {
        // The slug is restricted to [a-z0-9-], so the path stays inside the content directory.
        /** @psalm-suppress TaintedSSRF */
        $text = file_get_contents($path);
        if (false === $text) {
            return null;
        }

        $meta = [];
        $body = $text;
        if (1 === preg_match('/^---\R(.*?)\R---\R?(.*)$/s', $text, $matches)) {
            try {
                $parsed = Yaml::parse($matches[1], Yaml::PARSE_DATETIME);
            } catch (\Throwable) {
                return null;
            }
            if (!is_array($parsed)) {
                return null;
            }
            $meta = $parsed;
            $body = $matches[2];
        }

        $title = is_string($meta['title'] ?? null) ? trim($meta['title']) : '';
        if ('' === $title) {
            return null;
        }

        $excerpt = is_string($meta['excerpt'] ?? null) ? trim($meta['excerpt']) : '';
        $publishedAt = new \DateTimeImmutable('1970-01-01');
        if (isset($meta['date'])) {
            try {
                $date = $meta['date'];
                if ($date instanceof \DateTimeInterface) {
                    $publishedAt = \DateTimeImmutable::createFromInterface($date);
                } elseif (is_string($date)) {
                    $publishedAt = new \DateTimeImmutable($date);
                } else {
                    return null;
                }
            } catch (\Exception) {
                return null;
            }
        }

        return new BlogArticle($slug, $title, $excerpt, $publishedAt, trim($body));
    }
}

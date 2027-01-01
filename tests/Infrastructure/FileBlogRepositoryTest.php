<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure;

use App\Blog\Domain\Model\BlogArticle;
use App\Blog\Infrastructure\Content\FileBlogRepository;
use PHPUnit\Framework\TestCase;

final class FileBlogRepositoryTest extends TestCase
{
    private string $directory;

    #[\Override]
    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/poziomjeden-blog-'.bin2hex(random_bytes(6));
    }

    #[\Override]
    protected function tearDown(): void
    {
        if (is_dir($this->directory)) {
            foreach (glob($this->directory.'/*') ?: [] as $file) {
                unlink($file);
            }
            rmdir($this->directory);
        }
    }

    public function testMissingDirectoryIsEmpty(): void
    {
        self::assertSame([], (new FileBlogRepository($this->directory))->findAll());
        self::assertNull((new FileBlogRepository($this->directory))->findBySlug('wpis'));
    }

    public function testReadsAndSortsMarkdownFiles(): void
    {
        mkdir($this->directory);
        file_put_contents($this->directory.'/starszy.md', "---\ntitle: Starszy wpis\ndate: 2026-12-01\nexcerpt: Opis starszego\n---\n\nPierwszy akapit.\n\nDrugi akapit.\n");
        file_put_contents($this->directory.'/nowszy.md', "---\ntitle: Nowszy wpis\ndate: 2027-01-02\n---\nTreść nowszego.\n");
        file_put_contents($this->directory.'/bez-daty.md', "---\ntitle: Bez daty\n---\nBez daty.");
        file_put_contents($this->directory.'/to-nie-artykul.txt', 'ignored');
        file_put_contents($this->directory.'/Wielkie-Litery.md', "---\ntitle: Zły slug\n---\nTreść");
        mkdir($this->directory.'/katalog.md');

        $repository = new FileBlogRepository($this->directory);
        $articles = $repository->findAll();

        self::assertSame(['Nowszy wpis', 'Starszy wpis', 'Bez daty'], array_map(static fn (BlogArticle $article): string => $article->title, $articles));
        self::assertSame('nowszy', $articles[0]->slug);
        self::assertSame('2026-12-01', $articles[1]->publishedAt->format('Y-m-d'));
        self::assertCount(2, $articles[1]->paragraphs());
        self::assertSame('Opis starszego', $articles[1]->excerpt);
        self::assertSame('1970-01-01', $articles[2]->publishedAt->format('Y-m-d'));

        $found = $repository->findBySlug('starszy');
        self::assertNotNull($found);
        self::assertSame('Starszy wpis', $found->title);
        self::assertNull($repository->findBySlug('../starszy'));
        self::assertNull($repository->findBySlug('brak'));
    }

    public function testSkipsBrokenArticles(): void
    {
        mkdir($this->directory);
        file_put_contents($this->directory.'/brak-tytulu.md', "---\ndate: 2027-01-01\n---\nTreść");
        file_put_contents($this->directory.'/zla-data.md', "---\ntitle: Zła data\ndate: nie-data\n---\nTreść");
        file_put_contents($this->directory.'/brak-daty.md', "---\ntitle: Brak daty\ndate: [1]\n---\nTreść");
        file_put_contents($this->directory.'/zly-yaml.md', "---\ntitle: [\n---\nTreść");

        self::assertSame([], (new FileBlogRepository($this->directory))->findAll());
    }
}

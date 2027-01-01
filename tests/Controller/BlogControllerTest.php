<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Tests\Support\ReactPropsTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class BlogControllerTest extends WebTestCase
{
    use ReactPropsTrait;

    public function testBlogIndexAndArticle(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/blog');

        self::assertResponseIsSuccessful();
        self::assertSame('Blog', $this->reactComponent($crawler));
        $props = $this->reactProps($crawler);
        self::assertSame('/blog', $props['blogUrl']);
        self::assertSame(['Pierwszy wpis na blogu Poziom Jeden', 'Jak powstaje katalog gier'], array_column($props['articles'], 'title'));
        self::assertSame('/blog/pierwszy-wpis', $props['articles'][0]['url']);
        self::assertSame('01.01.2027', $props['articles'][0]['publishedAtDisplay']);
        self::assertSame('Krótkie powitanie i wyjaśnienie, co będzie pojawiać się w tym miejscu.', $props['articles'][0]['excerpt']);

        $crawler = $client->request('GET', '/blog/pierwszy-wpis');
        self::assertResponseIsSuccessful();
        self::assertSame('BlogPost', $this->reactComponent($crawler));
        $props = $this->reactProps($crawler);
        self::assertSame('Pierwszy wpis na blogu Poziom Jeden — Poziom Jeden', $props['title']);
        self::assertSame('Pierwszy wpis na blogu Poziom Jeden', $props['article']['title']);
        self::assertSame('01.01.2027', $props['article']['publishedAtDisplay']);
        self::assertCount(3, $props['article']['paragraphs']);
        self::assertStringContainsString('content/blog/', $props['article']['paragraphs'][0]);
    }

    public function testUnknownArticleIsNotFound(): void
    {
        $client = static::createClient();
        $client->request('GET', '/blog/nie-ma-takiego-wpisu');

        self::assertResponseStatusCodeSame(404);
    }
}

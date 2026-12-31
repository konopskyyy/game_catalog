<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Tests\Support\ReactPropsTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class GameControllerTest extends WebTestCase
{
    use ReactPropsTrait;

    public function testHomeRedirectsToCatalog(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        self::assertResponseRedirects('/gry');
    }

    public function testCatalogMountsReactWithThemeAssets(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/gry');

        self::assertResponseIsSuccessful();
        self::assertSame('Catalog', $this->reactComponent($crawler));
        self::assertSelectorNotExists('turbo-frame#games');
        self::assertSelectorExists('noscript');

        $props = $this->reactProps($crawler);
        self::assertCount(9, $props['games']);
        self::assertSame(12, $props['total']);
        self::assertSame(2, $props['pageCount']);
        self::assertNull($props['clearUrl']);
        // Catalog.js reads the sorts as a map of key to label.
        self::assertSame('Tytuł A–Z', $props['sorts']['title']);
        self::assertSame([
            'q' => '', 'type' => '', 'sort' => 'featured',
        ], $props['filters']);

        $imports = json_decode($crawler->filter('script[type="importmap"]')->text(null, false), true)['imports'];
        foreach (['app', '@hotwired/stimulus', '@symfony/stimulus-bundle', 'react', 'react-dom/client', '@symfony/ux-react'] as $name) {
            self::assertArrayHasKey($name, $imports);
            self::assertStringStartsWith('/assets/', $imports[$name]);
        }
        self::assertArrayNotHasKey('@hotwired/turbo', $imports);

        $cssHref = $crawler->filter('link[rel="stylesheet"]')->attr('href');
        self::assertNotNull($cssHref);
        $client->request('GET', $cssHref);
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'text/css');
        self::assertStringContainsString('--m-sky: #5C94FC', (string) $client->getResponse()->getContent());
        self::assertStringNotContainsString('https://fonts.googleapis.com', (string) $client->getResponse()->getContent());
    }

    public function testFilterByQueryAndType(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/gry', ['q' => 'Celeste']);
        $props = $this->reactProps($crawler);
        self::assertSame('Catalog', $this->reactComponent($crawler));
        self::assertCount(1, $props['games']);
        self::assertSame('Celeste', $props['games'][0]['title']);
        self::assertSame(1, $props['total']);

        $crawler = $client->request('GET', '/gry', ['type' => 'roguelike']);
        $props = $this->reactProps($crawler);
        self::assertCount(3, $props['games']);
        self::assertSame('roguelike', $props['filters']['type']);
        self::assertSame('/gry', $props['clearUrl']);
        $active = array_values(array_filter($props['types'], static fn (array $type): bool => 'roguelike' === $type['value']));
        self::assertCount(1, $active);
        self::assertSame(3, $active[0]['count']);
        self::assertSame('/gry?type=roguelike&sort=featured', $active[0]['url']);

        // A LIKE wildcard is not a type.
        $crawler = $client->request('GET', '/gry', ['type' => '%']);
        self::assertSame(0, $this->reactProps($crawler)['total']);
    }

    public function testPaginationKeepsFilters(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/gry', ['sort' => 'title', 'page' => 2]);
        $props = $this->reactProps($crawler);

        self::assertSame(2, $props['page']);
        self::assertCount(3, $props['games']);
        self::assertSame(['Stardew Valley', 'Terraria', 'Undertale'], array_column($props['games'], 'title'));
        self::assertSame('/gry?sort=title&page=1', $props['prevUrl']);
        self::assertNull($props['nextUrl']);
        self::assertTrue($props['pages'][1]['current']);
        self::assertFalse($props['pages'][0]['current']);

        $crawler = $client->request('GET', '/gry', ['q' => 'the', 'type' => 'rpg', 'sort' => 'newest', 'page' => 1]);
        $props = $this->reactProps($crawler);
        $allChip = array_values(array_filter($props['types'], static fn (array $type): bool => 'rpg' === $type['value']));
        self::assertSame('/gry?q=the&type=rpg&sort=newest', $allChip[0]['url']);
        self::assertSame('/gry?q=the&sort=newest', $props['chipAllUrl']);
    }

    public function testGameDetailAndNotFound(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/gry/hollow-knight');

        self::assertResponseIsSuccessful();
        self::assertSame('GameDetails', $this->reactComponent($crawler));
        $props = $this->reactProps($crawler);
        self::assertSame('Hollow Knight', $props['game']['title']);
        self::assertSame('Team Cherry', $props['game']['developer']);
        self::assertSame('24.02.2017', $props['game']['releaseDateDisplay']);
        self::assertSame(['Metroidvania', 'Akcja'], array_column($props['game']['typeLinks'], 'label'));
        self::assertSame('Więcej z typu Metroidvania', $props['relatedHeading']);
        self::assertSame(['Hades', 'Dead Cells', 'Cuphead'], array_column($props['related'], 'title'));

        $crawler = $client->request('GET', '/gry/celeste');
        self::assertSame([], $this->reactProps($crawler)['related']);
    }

    public function testNotFoundPageMountsReact(): void
    {
        // The error templates are only used without debug mode.
        $client = static::createClient(['debug' => false]);
        $crawler = $client->request('GET', '/gry/nie-ma-takiej-gry-xyz');

        self::assertResponseStatusCodeSame(404);
        self::assertSame('Error404', $this->reactComponent($crawler));
        self::assertSame('/gry', $this->reactProps($crawler)['searchUrl']);
    }

    public function testGuestHeaderOffersLoginOnly(): void
    {
        $client = static::createClient();
        $props = $this->reactProps($client->request('GET', '/gry'));

        self::assertSame('/login', $props['loginUrl']);
        self::assertNull($props['panelUrl']);
        self::assertNull($props['adminUrl']);
        self::assertNull($props['logoutUrl']);
    }

    public function testCatalogComponentsUsePlainEsModules(): void
    {
        $dir = static::getContainer()->getParameter('kernel.project_dir').'/assets/react/controllers';
        $files = glob($dir.'/*.js');
        self::assertNotEmpty($files);

        foreach ($files as $file) {
            $source = (string) file_get_contents($file);
            self::assertStringContainsString('React.createElement', $source, $file);
            self::assertStringNotContainsString('@hotwired/turbo', $source, $file);
        }
    }

    public function testCatalogProps(): void
    {
        $client = static::createClient();
        $props = $this->reactProps($client->request('GET', '/gry', ['q' => 'Celeste']));

        $card = $props['games'][0];
        self::assertStringStartsWith('/assets/images/covers/celeste-', $card['coverUrl']);
        unset($card['coverUrl']);
        self::assertSame([
            'title' => 'Celeste',
            'slug' => 'celeste',
            'tagline' => $card['tagline'],
            'developer' => 'Extremely OK Games',
            'types' => ['platformer'],
            'typeLabels' => ['Platformówka'],
            'releaseYear' => '2018',
            'detailUrl' => '/gry/celeste',
            'featured' => true,
        ], $card);
        self::assertSame([['page' => 1, 'url' => '/gry?q=Celeste&sort=featured&page=1', 'current' => true]], $props['pages']);
        self::assertNull($props['prevUrl']);
        self::assertNull($props['nextUrl']);
        self::assertSame('/gry', $props['clearUrl']);
        self::assertSame('Katalog gier indie — Poziom Jeden', $props['title']);
        self::assertSame('/', $props['homeUrl']);
        self::assertSame('/gry', $props['catalogUrl']);
        self::assertSame('/gry?sort=newest', $props['newestUrl']);
        self::assertNull($props['logoutToken']);
        self::assertNull($props['username']);
        self::assertFalse($props['isAdmin']);

        $props = $this->reactProps($client->request('GET', '/gry'));
        self::assertNull($props['prevUrl']);
        self::assertSame('/gry?sort=featured&page=2', $props['nextUrl']);
        self::assertSame([1, 2], array_column($props['pages'], 'page'));
        self::assertNull($this->reactProps($client->request('GET', '/gry', ['sort' => 'featured']))['clearUrl']);
        self::assertSame('/gry', $this->reactProps($client->request('GET', '/gry', ['sort' => 'title']))['clearUrl']);
    }

    public function testGameDetailsProps(): void
    {
        $client = static::createClient();
        $props = $this->reactProps($client->request('GET', '/gry/hollow-knight'));

        self::assertSame('Hollow Knight — Poziom Jeden', $props['title']);
        self::assertSame([
            ['value' => 'metroidvania', 'label' => 'Metroidvania', 'url' => '/gry?type=metroidvania'],
            ['value' => 'action', 'label' => 'Akcja', 'url' => '/gry?type=action'],
        ], $props['game']['typeLinks']);
        self::assertSame([
            ['label' => 'Katalog gier', 'url' => '/gry'],
            ['label' => 'Metroidvania', 'url' => '/gry?type=metroidvania'],
            ['label' => 'Akcja', 'url' => '/gry?type=action'],
            ['label' => 'Hollow Knight', 'url' => null],
        ], $props['breadcrumbs']);
        self::assertSame('2017-02-24', $props['game']['releaseDate']);
        self::assertSame('hollow-knight', $props['game']['slug']);
        self::assertNotEmpty($props['game']['tagline']);
        self::assertTrue($props['game']['featured']);
        self::assertContains('Soulslike', $props['game']['tags']);
        self::assertCount(2, $props['game']['descriptionParagraphs']);
        self::assertStringStartsWith('/assets/images/covers/hollow-knight-', $props['game']['coverUrl']);
        self::assertArrayHasKey('storeUrl', $props['game']);

        $related = $props['related'][0];
        self::assertStringStartsWith('/assets/images/covers/hades-', $related['coverUrl']);
        unset($related['coverUrl']);
        self::assertSame(['title' => 'Hades', 'developer' => 'Supergiant Games', 'releaseYear' => '2020', 'detailUrl' => '/gry/hades'], $related);

        self::assertNull($this->reactProps($client->request('GET', '/gry/celeste'))['relatedHeading']);
    }
}

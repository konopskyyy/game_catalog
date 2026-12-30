<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class GameControllerTest extends WebTestCase
{
    public function testHomeRedirectsToCatalog(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        self::assertResponseRedirects('/gry');
    }

    public function testCatalogRendersGamesInsideTurboFrame(): void
    {
        $client = static::createClient();
        $client->request('GET', '/gry');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('turbo-frame#games');
        self::assertSelectorExists('script[type="importmap"]');
        self::assertSelectorTextContains('.results-count strong', '12');
        // Na pierwszej stronie (9 na stronę) jest więcej niż jedna gra, ale mniej niż wszystkie 12.
        self::assertCount(9, $client->getCrawler()->filter('.game-card'));
    }

    public function testFilterByQueryAndGenre(): void
    {
        $client = static::createClient();
        $client->request('GET', '/gry', ['q' => 'Celeste']);

        self::assertResponseIsSuccessful();
        self::assertCount(1, $client->getCrawler()->filter('.game-card'));
        self::assertSelectorTextContains('.card-title', 'Celeste');

        $client->request('GET', '/gry', ['genre' => 'Roguelike']);
        self::assertResponseIsSuccessful();
        $cards = $client->getCrawler()->filter('.game-card .genre-pill');
        self::assertCount(2, $cards);
        foreach ($cards as $card) {
            self::assertSame('Roguelike', trim($card->textContent));
        }
    }

    public function testPaginationKeepsFilters(): void
    {
        $client = static::createClient();
        $client->request('GET', '/gry', ['sort' => 'title', 'page' => 2]);

        self::assertResponseIsSuccessful();
        self::assertCount(3, $client->getCrawler()->filter('.game-card'));
        self::assertSelectorExists('.page-current');
        self::assertSame('2', trim($client->getCrawler()->filter('.page-current')->text()));
    }

    public function testGameDetailAndNotFound(): void
    {
        $client = static::createClient();
        $client->request('GET', '/gry/hollow-knight');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Hollow Knight');
        self::assertSelectorTextContains('.detail-meta', 'Team Cherry');
        self::assertSelectorNotExists('turbo-frame#games');

        $client->request('GET', '/gry/nie-ma-takiej-gry-xyz');
        self::assertResponseStatusCodeSame(404);
    }
}

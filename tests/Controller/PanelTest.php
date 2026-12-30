<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Catalog\Game\Domain\Repository\GameRepositoryInterface;
use App\Tests\Support\DatabaseTransaction;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class PanelTest extends WebTestCase
{
    use DatabaseTransaction;

    private KernelBrowser $client;

    #[\Override]
    protected function setUp(): void
    {
        $this->client = static::createClient([], ['HTTP_SEC_FETCH_SITE' => 'same-origin']);
        // one kernel for the whole test, so that the transaction stays open
        $this->client->disableReboot();
        $this->beginTransaction();
    }

    public function testAnonymous(): void
    {
        foreach (['/panel', '/admin'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseRedirects('/login');
        }

        $this->client->request('GET', '/panel/api/gry', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(401);
        self::assertArrayHasKey('message', $this->json());
    }

    public function testReactIsServedLocally(): void
    {
        $this->logIn('dev');
        $crawler = $this->client->request('GET', '/panel');
        $imports = json_decode($crawler->filter('script[type="importmap"]')->text(null, false), true)['imports'];

        foreach (['react', 'react-dom/client', '@symfony/ux-react'] as $name) {
            self::assertStringStartsWith('/assets/', $imports[$name]);
        }
    }

    public function testPanelShowsOnlyOwnGames(): void
    {
        $this->logIn('dev');
        $props = $this->props('/panel', '.react-games-manager');

        self::assertEqualsCanonicalizing(['Celeste', 'Cuphead', 'Dead Cells', 'Stardew Valley'], array_column($props['games'], 'title'));
        self::assertSelectorExists('.logout-form');
        self::assertSelectorNotExists('a[href="/admin"]');

        $this->client->request('GET', '/admin');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/panel/gry/'.$this->gameId('hollow-knight').'/edycja');
        self::assertResponseStatusCodeSame(403);
    }

    public function testCreateUpdateDelete(): void
    {
        $this->logIn('dev');
        $token = $this->props('/panel/gry/nowa', '.react-game-form')['csrfToken'];

        $this->client->request('POST', '/panel/api/gry', $this->fields());
        self::assertResponseStatusCodeSame(403);
        self::assertArrayHasKey('message', $this->json());

        $this->client->request('POST', '/panel/api/gry', ['title' => '', 'slug' => 'bad slug', 'types' => ['unknown'], '_csrf_token' => $token] + $this->fields());
        self::assertResponseStatusCodeSame(422);
        self::assertEqualsCanonicalizing(['title', 'slug', 'types'], array_keys($this->json()['errors']));

        $png = tempnam(sys_get_temp_dir(), 'cover');
        file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        $this->client->request('POST', '/panel/api/gry', ['_csrf_token' => $token] + $this->fields(), ['coverImage' => new UploadedFile($png, 'cover.png', 'image/png', null, true)]);
        self::assertResponseStatusCodeSame(201);
        ['id' => $id, 'redirect' => $redirect] = $this->json();
        self::assertSame('/gry/new-game', $redirect);

        $this->client->request('GET', '/panel/api/gry/'.$id);
        $cover = $this->json()['coverImage'];
        $file = static::getContainer()->getParameter('kernel.project_dir').'/public/'.$cover;
        self::assertMatchesRegularExpression('#^uploads/covers/new-game-.+\.png$#', $cover);
        self::assertFileExists($file);

        $this->client->request('POST', '/panel/api/gry/'.$id, ['_csrf_token' => $token, 'slug' => 'celeste'] + $this->fields());
        self::assertResponseStatusCodeSame(422);
        self::assertArrayHasKey('slug', $this->json()['errors']);

        $this->client->request('POST', '/panel/api/gry/'.$id, ['_csrf_token' => $token, 'title' => 'Changed'] + $this->fields());
        self::assertResponseStatusCodeSame(200);
        self::assertFileExists($file);

        $this->client->request('POST', '/panel/api/gry/'.$id.'/usun', ['_csrf_token' => $token]);
        self::assertResponseStatusCodeSame(200);
        self::assertFileDoesNotExist($file);

        $this->client->request('GET', '/panel/api/gry/'.$id);
        self::assertResponseStatusCodeSame(404);
        self::assertArrayHasKey('message', $this->json());
    }

    public function testInvalidCover(): void
    {
        $this->logIn('dev');
        $token = $this->props('/panel/gry/nowa', '.react-game-form')['csrfToken'];
        file_put_contents($text = tempnam(sys_get_temp_dir(), 'cover'), 'text');

        $this->client->request('POST', '/panel/api/gry', ['_csrf_token' => $token] + $this->fields(), ['coverImage' => new UploadedFile($text, 'cover.txt', 'text/plain', null, true)]);

        self::assertResponseStatusCodeSame(422);
        self::assertArrayHasKey('coverImage', $this->json()['errors']);
    }

    public function testForeignGameAndAdmin(): void
    {
        $this->logIn('dev');
        $token = $this->props('/panel/gry/nowa', '.react-game-form')['csrfToken'];
        $this->client->request('POST', '/panel/api/gry/'.$this->gameId('hollow-knight').'/usun', ['_csrf_token' => $token]);
        self::assertResponseStatusCodeSame(403);
        self::assertResponseHeaderSame('Content-Type', 'application/json');

        $this->logIn('admin');
        $props = $this->props('/admin', '.react-games-manager');
        self::assertCount(12, $props['games']);
        self::assertTrue($props['isAdmin']);
        $this->client->request('POST', '/panel/api/gry/'.$this->gameId('celeste'), ['_csrf_token' => $props['csrfToken'], 'slug' => 'celeste'] + $this->fields());
        self::assertResponseStatusCodeSame(200);
    }

    public function testDictionary(): void
    {
        $this->logIn('admin');
        $this->client->request('GET', '/admin');
        $this->client->submitForm('Dodaj typ', ['value' => 'survival']);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.dictionary-list', 'Survival');

        $this->client->submitForm('Dodaj typ', ['value' => 'action']);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.flash-error', 'już istnieje');

        $delete = fn (string $value) => $this->client->submit($this->client->getCrawler()->filterXPath('//li[contains(., "('.$value.')")]//form')->form());
        $delete('roguelike');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.flash-error', 'używana w grach');

        $delete('survival');
        $this->client->followRedirect();
        self::assertSelectorTextNotContains('.dictionary-list', 'Survival');

        $this->client->request('POST', '/admin/slownik', ['value' => 'survival', '_csrf_token' => 'wrong']);
        self::assertResponseStatusCodeSame(403);
    }

    private function logIn(string $name): void
    {
        $this->client->loginUser(static::getContainer()->get(UserRepositoryInterface::class)->findOneByEmail($name.'@poziomjeden.pl'));
    }

    private function gameId(string $slug): string
    {
        return static::getContainer()->get(GameRepositoryInterface::class)->findBySlug($slug)->getId()->toRfc4122();
    }

    private function props(string $url, string $selector): array
    {
        $crawler = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();

        return json_decode($crawler->filter($selector)->attr('data-symfony--ux-react--react-props-value'), true, flags: \JSON_THROW_ON_ERROR);
    }

    private function json(): array
    {
        return json_decode($this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }

    private function fields(): array
    {
        return ['title' => 'New game', 'slug' => 'new-game', 'tagline' => 'Tagline', 'description' => 'Description', 'developer' => 'Developer', 'types' => ['action'], 'releaseDate' => '2026-01-02'];
    }
}

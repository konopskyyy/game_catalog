<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Catalog\Game\Domain\Repository\GameRepositoryInterface;
use App\Tests\Support\DatabaseTransaction;
use App\Tests\Support\ReactPropsTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class PanelTest extends WebTestCase
{
    use DatabaseTransaction;
    use ReactPropsTrait;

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
        self::assertSame('Panel', $this->reactComponent($crawler));
        $imports = json_decode($crawler->filter('script[type="importmap"]')->text(null, false), true)['imports'];

        foreach (['react', 'react-dom/client', '@symfony/ux-react'] as $name) {
            self::assertStringStartsWith('/assets/', $imports[$name]);
        }
        self::assertArrayNotHasKey('@hotwired/turbo', $imports);
    }

    public function testPanelShowsOnlyOwnGames(): void
    {
        $this->logIn('dev');
        $props = $this->props('/panel');

        self::assertSame('Panel', $this->reactComponent($this->client->getCrawler()));
        self::assertEqualsCanonicalizing(['Celeste', 'Cuphead', 'Dead Cells', 'Stardew Valley'], array_column($props['games'], 'title'));
        self::assertNotEmpty($props['logoutToken']);
        self::assertSame('/panel', $props['panelUrl']);
        self::assertNull($props['loginUrl']);
        self::assertNull($props['adminUrl']);
        self::assertFalse($props['isAdmin']);

        $this->client->request('GET', '/admin');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/panel/gry/'.$this->gameId('hollow-knight').'/edycja');
        self::assertResponseStatusCodeSame(403);
    }

    public function testCreateUpdateDelete(): void
    {
        $this->logIn('dev');
        $props = $this->props('/panel/gry/nowa');
        self::assertSame('GameForm', $this->reactComponent($this->client->getCrawler()));
        self::assertSame('Nowa gra', $props['heading']);
        self::assertSame('/panel', $props['backUrl']);
        $token = $props['csrfToken'];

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
        $token = $this->props('/panel/gry/nowa')['csrfToken'];
        file_put_contents($text = tempnam(sys_get_temp_dir(), 'cover'), 'text');

        $this->client->request('POST', '/panel/api/gry', ['_csrf_token' => $token] + $this->fields(), ['coverImage' => new UploadedFile($text, 'cover.txt', 'text/plain', null, true)]);

        self::assertResponseStatusCodeSame(422);
        self::assertArrayHasKey('coverImage', $this->json()['errors']);
    }

    public function testForeignGameAndAdmin(): void
    {
        $this->logIn('dev');
        $token = $this->props('/panel/gry/nowa')['csrfToken'];
        $this->client->request('POST', '/panel/api/gry/'.$this->gameId('hollow-knight').'/usun', ['_csrf_token' => $token]);
        self::assertResponseStatusCodeSame(403);
        self::assertResponseHeaderSame('Content-Type', 'application/json');

        $this->logIn('admin');
        $props = $this->props('/admin');
        self::assertSame('Admin', $this->reactComponent($this->client->getCrawler()));
        self::assertCount(12, $props['games']);
        self::assertTrue($props['isAdmin']);
        self::assertNotEmpty($props['entries']);
        $this->client->request('POST', '/panel/api/gry/'.$this->gameId('celeste'), ['_csrf_token' => $props['csrfToken'], 'slug' => 'celeste'] + $this->fields());
        self::assertResponseStatusCodeSame(200);
    }

    public function testDictionary(): void
    {
        $this->logIn('admin');
        $props = $this->props('/admin');
        $token = $props['dictionaryCsrfToken'];

        $this->client->request('POST', $props['dictionaryAddUrl'], ['value' => 'survival', '_csrf_token' => $token]);
        $this->client->followRedirect();
        $props = $this->reactProps($this->client->getCrawler());
        self::assertContains('Survival', array_column($props['entries'], 'label'));
        self::assertContains('Dodano wartość do słownika.', $props['flashes']['success'] ?? []);

        $this->client->request('POST', $props['dictionaryAddUrl'], ['value' => 'action', '_csrf_token' => $token]);
        $this->client->followRedirect();
        $props = $this->reactProps($this->client->getCrawler());
        self::assertNotEmpty($props['flashes']['error'] ?? []);
        self::assertStringContainsString('już istnieje', implode(' ', $props['flashes']['error']));

        $deleteUrl = $this->dictionaryDeleteUrl($props, 'roguelike');
        $this->client->request('POST', $deleteUrl, ['_csrf_token' => $token]);
        $this->client->followRedirect();
        $props = $this->reactProps($this->client->getCrawler());
        self::assertStringContainsString('używana w grach', implode(' ', $props['flashes']['error'] ?? []));

        $deleteUrl = $this->dictionaryDeleteUrl($props, 'survival');
        $this->client->request('POST', $deleteUrl, ['_csrf_token' => $token]);
        $this->client->followRedirect();
        $props = $this->reactProps($this->client->getCrawler());
        self::assertNotContains('Survival', array_column($props['entries'], 'label'));

        $this->client->request('POST', '/admin/slownik', ['value' => 'survival', '_csrf_token' => 'wrong']);
        self::assertResponseStatusCodeSame(403);
    }

    public function testPanelAndAdminProps(): void
    {
        $this->logIn('dev');
        $props = $this->props('/panel');
        self::assertSame('Panel twórcy — Poziom Jeden', $props['title']);
        self::assertSame('dev@poziomjeden.pl', $props['username']);
        self::assertSame('/logout', $props['logoutUrl']);
        self::assertSame('/panel/gry/nowa', $props['newUrl']);
        self::assertSame('/panel/api/gry', $props['listUrl']);

        $id = $this->gameId('celeste');
        $celeste = array_column($props['games'], null, 'slug')['celeste'];
        self::assertStringStartsWith('/assets/images/covers/celeste-', $celeste['coverUrl']);
        self::assertSame('/gry/celeste', $celeste['viewUrl']);
        self::assertSame('/panel/gry/'.$id.'/edycja', $celeste['editUrl']);
        self::assertSame('/panel/api/gry/'.$id.'/usun', $celeste['deleteUrl']);

        $form = $this->props('/panel/gry/'.$id.'/edycja');
        self::assertSame('Edycja: Celeste — Poziom Jeden', $form['title']);
        self::assertSame('Edycja: Celeste', $form['heading']);
        self::assertSame('/panel', $form['backUrl']);
        self::assertSame('/panel/api/gry/'.$id, $form['submitUrl']);
        self::assertSame('celeste', $form['game']['slug']);

        $form = $this->props('/panel/gry/nowa');
        self::assertNull($form['game']);
        self::assertSame('/panel/api/gry', $form['submitUrl']);
        self::assertSame('Nowa gra — Poziom Jeden', $form['title']);

        $this->logIn('admin');
        $props = $this->props('/admin');
        self::assertSame('Panel administratora — Poziom Jeden', $props['title']);
        self::assertSame('/admin', $props['adminUrl']);
        self::assertSame('/admin/slownik', $props['dictionaryAddUrl']);
        $action = array_column($props['entries'], null, 'value')['action'];
        self::assertSame('type', $action['key']);
        self::assertSame('Akcja', $action['label']);
        self::assertSame('/admin/slownik/'.$action['id'].'/usun', $action['deleteUrl']);
    }

    private function dictionaryDeleteUrl(array $props, string $value): string
    {
        $entries = array_values(array_filter($props['entries'], static fn (array $entry): bool => $entry['value'] === $value));
        self::assertCount(1, $entries);

        return $entries[0]['deleteUrl'];
    }

    private function logIn(string $name): void
    {
        $this->client->loginUser(static::getContainer()->get(UserRepositoryInterface::class)->findOneByEmail($name.'@poziomjeden.pl'));
    }

    private function gameId(string $slug): string
    {
        return static::getContainer()->get(GameRepositoryInterface::class)->findBySlug($slug)->getId()->toRfc4122();
    }

    /**
     * @return array<string, mixed>
     */
    private function props(string $url): array
    {
        $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();

        return $this->reactProps($this->client->getCrawler());
    }

    /**
     * @return array<string, mixed>
     */
    private function json(): array
    {
        return json_decode($this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<string, mixed>
     */
    private function fields(): array
    {
        return ['title' => 'New game', 'slug' => 'new-game', 'tagline' => 'Tagline', 'description' => 'Description', 'developer' => 'Developer', 'types' => ['action'], 'releaseDate' => '2026-01-02'];
    }
}

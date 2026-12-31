<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Tests\Support\ReactPropsTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class SecurityControllerTest extends WebTestCase
{
    use ReactPropsTrait;

    public function testLoginAndLogout(): void
    {
        $client = static::createClient([], ['HTTP_SEC_FETCH_SITE' => 'same-origin']);
        $this->submitLogin($client, 'dev12345');

        self::assertResponseRedirects('/panel');

        $crawler = $client->request('GET', '/login');
        self::assertNotNull(static::getContainer()->get('security.token_storage')->getToken());
        $props = $this->reactProps($crawler);
        self::assertSame('Login', $this->reactComponent($crawler));
        self::assertNotEmpty($props['logoutToken']);

        $client->request('POST', '/logout', ['_csrf_token' => 'csrf-token']);

        self::assertResponseRedirects('/');
        self::assertNull(static::getContainer()->get('security.token_storage')->getToken());
    }

    public function testWrongPasswordShowsError(): void
    {
        $client = static::createClient([], ['HTTP_SEC_FETCH_SITE' => 'same-origin']);
        $this->submitLogin($client, 'wrong');

        self::assertResponseRedirects('/login');
        $client->followRedirect();
        $props = $this->reactProps($client->getCrawler());
        self::assertSame('Login', $this->reactComponent($client->getCrawler()));
        self::assertSame('Nieprawidłowy e-mail lub hasło.', $props['error']);
        self::assertSame('dev@poziomjeden.pl', $props['lastUsername']);
    }

    private function submitLogin(KernelBrowser $client, string $password): void
    {
        $crawler = $client->request('GET', '/login');
        self::assertSame('Login', $this->reactComponent($crawler));
        $props = $this->reactProps($crawler);
        self::assertNotEmpty($props['csrfToken']);
        self::assertSame('Logowanie — Poziom Jeden', $props['title']);
        self::assertSame('/login', $props['loginUrl']);
        self::assertNull($props['error']);

        $client->request('POST', '/login', [
            'email' => 'dev@poziomjeden.pl',
            'password' => $password,
            '_csrf_token' => $props['csrfToken'],
        ]);
    }
}

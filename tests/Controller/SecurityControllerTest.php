<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class SecurityControllerTest extends WebTestCase
{
    public function testLoginAndLogout(): void
    {
        $client = static::createClient([], ['HTTP_SEC_FETCH_SITE' => 'same-origin']);
        $this->submitLogin($client, 'dev12345');

        self::assertResponseRedirects('/panel');

        $client->request('GET', '/login');
        self::assertNotNull(static::getContainer()->get('security.token_storage')->getToken());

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
        self::assertSelectorExists('.form-error');
    }

    private function submitLogin(KernelBrowser $client, string $password): void
    {
        $client->request('GET', '/login');
        $client->submitForm('Zaloguj się', ['email' => 'dev@poziomjeden.pl', 'password' => $password]);
    }
}

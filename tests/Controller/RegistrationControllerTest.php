<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Auth\Domain\Entity\User;
use App\Auth\Domain\Repository\TermsAcceptanceRepositoryInterface;
use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Tests\Support\DatabaseTransaction;
use App\Tests\Support\ReactPropsTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Mime\Email;

final class RegistrationControllerTest extends WebTestCase
{
    use ClockSensitiveTrait;
    use DatabaseTransaction;
    use ReactPropsTrait;

    private KernelBrowser $client;

    #[\Override]
    protected function setUp(): void
    {
        $this->client = static::createClient([], ['HTTP_SEC_FETCH_SITE' => 'same-origin']);
        $this->client->disableReboot();
        static::getContainer()->get('cache.rate_limiter')->clear();
        $this->beginTransaction();
    }

    public function testRegisterPageLinksToRegulationsAndFooter(): void
    {
        $crawler = $this->client->request('GET', '/rejestracja');

        self::assertResponseIsSuccessful();
        self::assertSame('Register', $this->reactComponent($crawler));
        $props = $this->reactProps($crawler);
        self::assertSame('Rejestracja — Poziom Jeden', $props['title']);
        self::assertSame('/rejestracja', $props['registerUrl']);
        self::assertSame('csrf-token', $props['csrfToken']);
        self::assertSame('/login', $props['loginUrl']);
        self::assertSame('/rejestracja', $props['registerUrl']);
        self::assertSame('/dokumenty/regulamin', $props['regulationsUrl']);
        self::assertSame('/blog', $props['blogUrl']);

        self::assertSame([
            ['regulamin', 'Regulamin', '/dokumenty/regulamin'],
            ['polityka-prywatnosci', 'Polityka prywatności', '/dokumenty/polityka-prywatnosci'],
            ['polityka-cookies', 'Polityka cookies', '/dokumenty/polityka-cookies'],
        ], array_map(
            static fn (array $document): array => [$document['slug'], $document['title'], $document['url']],
            $props['footer']['documents'],
        ));
        $documents = array_column($props['footer']['documents'], 'paragraphs', 'slug');
        self::assertGreaterThanOrEqual(12, \count($documents['regulamin']));
        foreach (['polityka-prywatnosci', 'polityka-cookies'] as $slug) {
            self::assertCount(3, $documents[$slug]);
            self::assertStringContainsString('Lorem ipsum', $documents[$slug][0]);
        }
        self::assertSame('https://patronite.pl/', $props['footer']['patroniteUrl']);
    }

    public function testRegisterActivateAndLogin(): void
    {
        $this->register(' Nowy@Example.com ', 'tajnehaslo1');

        self::assertResponseIsSuccessful();
        self::assertSame(
            ['message' => 'Sprawdź skrzynkę. Wysłaliśmy wiadomość z odnośnikiem aktywacyjnym.'],
            json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR),
        );
        self::assertEmailCount(1);
        self::assertEmailAddressContains($this->email(), 'To', 'nowy@example.com');
        self::assertEmailAddressContains($this->email(), 'From', 'newsletter@poziomjeden.pl');

        $user = $this->user('nowy@example.com');
        self::assertFalse($user->isActivated());
        $token = $user->getActivationToken();
        self::assertNotNull($token);
        self::assertEmailTextBodyContains($this->email(), '/rejestracja/aktywacja/'.$token);

        // Opening the link does not activate the account, because mail scanners open links.
        $crawler = $this->client->request('GET', '/rejestracja/aktywacja/'.$token);
        self::assertResponseIsSuccessful();
        self::assertSame('ActivationPage', $this->reactComponent($crawler));
        $props = $this->reactProps($crawler);
        self::assertSame('Aktywuj konto', $props['heading']);
        self::assertSame('Aktywuj konto', $props['buttonLabel']);
        self::assertSame('/rejestracja/aktywacja/'.$token, $props['actionUrl']);
        self::assertStringContainsString('nowy@example.com', $props['message']);
        self::assertFalse($this->user('nowy@example.com')->isActivated());

        $this->login('nowy@example.com', 'tajnehaslo1');
        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertSame('Konto nie jest jeszcze aktywne. Otwórz odnośnik z wiadomości e-mail.', $this->reactProps($this->client->getCrawler())['error']);
        $this->client->request('GET', '/panel');
        self::assertResponseRedirects('/login');

        $this->client->request('POST', '/rejestracja/aktywacja/'.$token, ['_csrf_token' => 'csrf-token']);
        self::assertResponseIsSuccessful();
        self::assertSame('ActivationPage', $this->reactComponent($this->client->getCrawler()));
        $props = $this->reactProps($this->client->getCrawler());
        self::assertSame('Konto aktywne', $props['heading']);
        self::assertArrayNotHasKey('actionUrl', $props);
        self::assertTrue($this->user('nowy@example.com')->isActivated());
        self::assertNull($this->user('nowy@example.com')->getActivationToken());

        $this->client->request('GET', '/rejestracja/aktywacja/'.$token);
        self::assertResponseStatusCodeSame(404);
        $this->client->request('POST', '/rejestracja/aktywacja/'.$token, ['_csrf_token' => 'csrf-token']);
        self::assertResponseStatusCodeSame(404);

        $this->login('nowy@example.com', 'tajnehaslo1');
        self::assertResponseRedirects('/panel');
        $this->client->request('GET', '/panel');
        self::assertResponseIsSuccessful();
        self::assertSame('Panel', $this->reactComponent($this->client->getCrawler()));
    }

    public function testExistingAccountGetsTheSameAnswerWithoutAnotherEmail(): void
    {
        $count = $this->userCount();
        $this->register('dev@poziomjeden.pl', 'innehaslo123');

        self::assertResponseIsSuccessful();
        self::assertSame($count, $this->userCount());
        self::assertEmailCount(0);
        self::assertTrue($this->user('dev@poziomjeden.pl')->isActivated());

        // The password of an active account did not change.
        $this->login('dev@poziomjeden.pl', 'dev12345');
        self::assertResponseRedirects('/panel');
    }

    public function testResendingActivationUpdatesThePasswordAndReusesTheToken(): void
    {
        $this->register('nowy@example.com', 'pierwszehaslo');
        $token = $this->user('nowy@example.com')->getActivationToken();
        self::assertNotNull($token);

        $this->register('nowy@example.com', 'drugiehaslo123');

        self::assertResponseIsSuccessful();
        self::assertSame(1, $this->userCount() - 3);
        self::assertEmailCount(2);
        self::assertSame($token, $this->user('nowy@example.com')->getActivationToken());
        self::assertSame($token, $this->submittedToken());
        self::assertEmailTextBodyContains($this->email(), '/rejestracja/aktywacja/'.$token);

        $this->client->request('POST', '/rejestracja/aktywacja/'.$token, ['_csrf_token' => 'csrf-token']);
        self::assertResponseIsSuccessful();
        $this->login('nowy@example.com', 'drugiehaslo123');
        self::assertResponseRedirects('/panel');
    }

    public function testInvalidDataCsrfAndUnknownToken(): void
    {
        $count = $this->userCount();
        $this->register('to-nie-email', 'tajnehaslo1');
        self::assertResponseStatusCodeSame(422);
        self::assertSame('Podaj poprawny adres e-mail.', $this->jsonMessage());

        $this->register('nowy@example.com', 'krotkie');
        self::assertResponseStatusCodeSame(422);
        self::assertSame('Hasło musi mieć co najmniej 8 znaków.', $this->jsonMessage());
        self::assertEmailCount(0);
        self::assertSame($count, $this->userCount());

        $this->client->request('POST', '/rejestracja', [
            'email' => 'nowy@example.com',
            'password' => 'tajnehaslo1',
            '_csrf_token' => 'wrong',
        ]);
        self::assertResponseStatusCodeSame(403);
        self::assertNull(static::getContainer()->get(UserRepositoryInterface::class)->findOneByEmail('nowy@example.com'));

        $this->client->request('GET', '/rejestracja/aktywacja/'.str_repeat('a', 64));
        self::assertResponseStatusCodeSame(404);
    }

    public function testActivationLinkExpiresAfterADay(): void
    {
        $clock = static::mockTime('2027-01-01 12:00:00');
        $this->register('nowy@example.com', 'tajnehaslo1');
        $token = (string) $this->submittedToken();

        $clock->sleep(24 * 3600 - 1);
        $this->client->request('GET', '/rejestracja/aktywacja/'.$token);
        self::assertResponseIsSuccessful();

        $clock->sleep(1);
        $this->client->request('GET', '/rejestracja/aktywacja/'.$token);
        self::assertResponseStatusCodeSame(404);
        $this->client->request('POST', '/rejestracja/aktywacja/'.$token, ['_csrf_token' => 'csrf-token']);
        self::assertResponseStatusCodeSame(404);
        self::assertFalse($this->user('nowy@example.com')->isActivated());

        // Registering again sends a new link.
        static::getContainer()->get('cache.rate_limiter')->clear();
        $this->register('nowy@example.com', 'tajnehaslo1');
        self::assertNotSame($token, $this->submittedToken());
        $this->client->request('POST', '/rejestracja/aktywacja/'.$this->submittedToken(), ['_csrf_token' => 'csrf-token']);
        self::assertResponseIsSuccessful();
    }

    public function testAcceptedTermsAreSaved(): void
    {
        static::mockTime('2027-01-01 12:00:00');
        $this->register('nowy@example.com', 'tajnehaslo1');

        $acceptances = static::getContainer()->get(TermsAcceptanceRepositoryInterface::class)->findByUser($this->user('nowy@example.com'));
        self::assertCount(1, $acceptances);
        self::assertSame('regulamin', $acceptances[0]->getDocumentSlug());
        self::assertSame('Regulamin', $acceptances[0]->getDocumentTitle());
        self::assertStringContainsString('Regulamin serwisu', $acceptances[0]->getDocumentContent());
        self::assertSame('2027-01-01 12:00:00', $acceptances[0]->getAcceptedAt()->format('Y-m-d H:i:s'));
    }

    public function testRegistrationNeedsTheTerms(): void
    {
        $this->client->request('POST', '/rejestracja', ['email' => 'nowy@example.com', 'password' => 'tajnehaslo1', '_csrf_token' => 'csrf-token']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('Zaakceptuj regulamin, aby założyć konto.', $this->jsonMessage());
        self::assertEmailCount(0);
        self::assertNull(static::getContainer()->get(UserRepositoryInterface::class)->findOneByEmail('nowy@example.com'));
    }

    public function testLinksIgnoreTheHostHeader(): void
    {
        $this->client->request('POST', '/rejestracja', [
            'email' => 'nowy@example.com',
            'password' => 'tajnehaslo1',
            'termsAccepted' => '1',
            '_csrf_token' => 'csrf-token',
        ], server: ['HTTP_HOST' => 'evil.example', 'HTTP_SEC_FETCH_SITE' => 'same-origin']);

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('http://localhost:8080/rejestracja/aktywacja/', (string) $this->email()->getTextBody());
        self::assertStringNotContainsString('evil.example', (string) $this->email()->getTextBody());
    }

    public function testRegistrationRateLimit(): void
    {
        for ($i = 0; $i < 5; ++$i) {
            $this->register('gracz'.$i.'@example.com', 'tajnehaslo1');
            self::assertResponseIsSuccessful();
        }

        $this->register('gracz5@example.com', 'tajnehaslo1');
        self::assertResponseStatusCodeSame(429);
        self::assertEmailCount(5);
        self::assertNull(static::getContainer()->get(UserRepositoryInterface::class)->findOneByEmail('gracz5@example.com'));
    }

    private function register(string $email, string $password): void
    {
        $this->client->request('POST', '/rejestracja', [
            'email' => $email,
            'password' => $password,
            'termsAccepted' => '1',
            '_csrf_token' => 'csrf-token',
        ]);
    }

    private function login(string $email, string $password): void
    {
        $this->client->request('POST', '/login', [
            'email' => $email,
            'password' => $password,
            '_csrf_token' => 'csrf-token',
        ]);
    }

    private function user(string $email): User
    {
        $user = static::getContainer()->get(UserRepositoryInterface::class)->findOneByEmail($email);
        self::assertNotNull($user);

        return $user;
    }

    private function userCount(): int
    {
        return static::getContainer()->get(EntityManagerInterface::class)->getRepository(User::class)->count();
    }

    private function email(): Email
    {
        $messages = self::getMailerMessages();
        $message = end($messages);
        self::assertInstanceOf(Email::class, $message);

        return $message;
    }

    private function submittedToken(): ?string
    {
        $body = (string) $this->email()->getTextBody();
        preg_match('#/rejestracja/aktywacja/([a-f0-9]{64})#', $body, $match);

        return $match[1] ?? null;
    }

    private function jsonMessage(): string
    {
        return (string) json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR)['message'];
    }
}

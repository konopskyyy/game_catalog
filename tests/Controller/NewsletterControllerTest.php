<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Newsletter\Domain\Entity\Subscriber;
use App\Newsletter\Domain\Repository\SubscriberRepositoryInterface;
use App\Tests\Support\DatabaseTransaction;
use App\Tests\Support\ReactPropsTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mime\Email;

final class NewsletterControllerTest extends WebTestCase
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
        static::getContainer()->get('cache.rate_limiter')->clear();
        $this->beginTransaction();
    }

    public function testEveryPageOffersTheNewsletter(): void
    {
        $props = $this->reactProps($this->client->request('GET', '/gry'));

        self::assertSame(['subscribeUrl' => '/newsletter', 'unsubscribeUrl' => '/newsletter/wypisz', 'csrfToken' => 'csrf-token'], $props['newsletter']);
    }

    public function testSubscribeConfirmAndUnsubscribe(): void
    {
        $this->post('/newsletter', ' Gracz@Example.com ');
        self::assertResponseIsSuccessful();
        $answer = $this->client->getResponse()->getContent();
        self::assertEmailCount(1);
        self::assertEmailAddressContains($this->email(), 'To', 'gracz@example.com');
        self::assertEmailAddressContains($this->email(), 'From', 'newsletter@poziomjeden.pl');

        $token = $this->subscriber('gracz@example.com')->getToken();
        self::assertEmailTextBodyContains($this->email(), '/newsletter/potwierdz/'.$token);

        // Opening the link changes nothing, because mail scanners open links.
        $props = $this->reactProps($this->client->request('GET', '/newsletter/potwierdz/'.$token));
        self::assertSame('NewsletterPage', $this->reactComponent($this->client->getCrawler()));
        self::assertSame('Potwierdzam zapis', $props['buttonLabel']);
        self::assertSame('/newsletter/potwierdz/'.$token, $props['actionUrl']);
        self::assertStringContainsString('gracz@example.com', $props['message']);
        self::assertFalse($this->subscriber('gracz@example.com')->isConfirmed());

        $this->submit('/newsletter/potwierdz/'.$token);
        self::assertResponseIsSuccessful();
        self::assertTrue($this->subscriber('gracz@example.com')->isConfirmed());
        self::assertEmailCount(2);
        self::assertEmailTextBodyContains($this->email(), '/newsletter/wypisz/'.$token);

        $this->submit('/newsletter/potwierdz/'.$token);
        self::assertEmailCount(2);

        // The same answer for a confirmed address, which gets an unsubscribe link.
        $this->post('/newsletter', 'gracz@example.com');
        self::assertSame($answer, $this->client->getResponse()->getContent());
        self::assertEmailCount(3);
        self::assertEmailTextBodyContains($this->email(), '/newsletter/wypisz/'.$token);

        $props = $this->reactProps($this->client->request('GET', '/newsletter/wypisz/'.$token));
        self::assertSame('Wypisz mnie', $props['buttonLabel']);
        self::assertSame('/newsletter/wypisz/'.$token, $props['actionUrl']);
        self::assertNotNull($this->find('gracz@example.com'));

        $this->submit('/newsletter/wypisz/'.$token);
        self::assertResponseIsSuccessful();
        self::assertNull($this->find('gracz@example.com'));

        $this->client->request('GET', '/newsletter/wypisz/'.$token);
        self::assertResponseStatusCodeSame(404);
        $this->submit('/newsletter/potwierdz/'.$token);
        self::assertResponseStatusCodeSame(404);
    }

    public function testUnsubscribeRequestDoesNotRevealTheList(): void
    {
        $this->post('/newsletter', 'gracz@example.com');

        $this->post('/newsletter/wypisz', 'gracz@example.com');
        $answer = $this->client->getResponse()->getContent();
        self::assertEmailTextBodyContains($this->email(), '/newsletter/wypisz/');

        $this->post('/newsletter/wypisz', 'obcy@example.com');
        self::assertSame($answer, $this->client->getResponse()->getContent());
        self::assertEmailCount(2);
    }

    public function testInvalidAddressAndToken(): void
    {
        $this->post('/newsletter', 'abc');
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('poprawny adres', json_decode((string) $this->client->getResponse()->getContent(), true)['message']);
        self::assertEmailCount(0);

        $this->client->request('POST', '/newsletter', ['email' => 'gracz@example.com', '_csrf_token' => 'wrong']);
        self::assertResponseStatusCodeSame(403);
        self::assertNull($this->find('gracz@example.com'));
    }

    public function testLinksIgnoreTheHostHeader(): void
    {
        $this->client->request('POST', '/newsletter', ['email' => 'gracz@example.com', '_csrf_token' => 'csrf-token'], server: ['HTTP_HOST' => 'evil.example', 'HTTP_SEC_FETCH_SITE' => 'same-origin']);

        self::assertStringNotContainsString('evil.example', (string) $this->email()->getTextBody());
    }

    public function testRateLimit(): void
    {
        for ($i = 0; $i < 5; ++$i) {
            $this->post('/newsletter', 'gracz@example.com');
            self::assertResponseIsSuccessful();
        }

        $this->post('/newsletter', 'gracz@example.com');
        self::assertResponseStatusCodeSame(429);
        self::assertEmailCount(5);
    }

    private function post(string $url, string $email): void
    {
        $this->submit($url, ['email' => $email]);
    }

    /**
     * @param array<string, string> $fields
     */
    private function submit(string $url, array $fields = []): void
    {
        $this->client->request('POST', $url, $fields + ['_csrf_token' => 'csrf-token']);
    }

    /** The last message sent during the test. */
    private function email(): Email
    {
        $messages = self::getMailerMessages();
        $message = end($messages);
        self::assertInstanceOf(Email::class, $message);

        return $message;
    }

    private function find(string $email): ?Subscriber
    {
        return static::getContainer()->get(SubscriberRepositoryInterface::class)->findByEmail($email);
    }

    private function subscriber(string $email): Subscriber
    {
        $subscriber = $this->find($email);
        self::assertNotNull($subscriber);

        return $subscriber;
    }
}

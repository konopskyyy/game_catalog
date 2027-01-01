<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Catalog\Game\Domain\Entity\GameComment;
use App\Catalog\Game\Domain\Entity\GameRating;
use App\Catalog\Game\Domain\Entity\GameReport;
use App\Tests\Support\DatabaseTransaction;
use App\Tests\Support\ReactPropsTrait;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mime\Email;

final class GameCommunityTest extends WebTestCase
{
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

    public function testGuestCannotRateOrComment(): void
    {
        $ratings = $this->total(GameRating::class);
        $comments = $this->total(GameComment::class);

        $this->post('/gry/celeste/ocena', ['value' => 5]);
        self::assertResponseRedirects('/login');
        $this->post('/gry/celeste/komentarze', ['content' => 'Treść']);
        self::assertResponseRedirects('/login');

        self::assertSame($ratings, $this->total(GameRating::class));
        self::assertSame($comments, $this->total(GameComment::class));
    }

    public function testRatingCanBeChanged(): void
    {
        $this->logIn('dev');
        $ratings = $this->total(GameRating::class);

        $this->post('/gry/celeste/ocena', ['value' => 2]);
        self::assertResponseIsSuccessful();
        // The fixtures hold one rating of Celeste: 5, by the admin.
        self::assertSame(['average' => 3.5, 'count' => 2, 'userRating' => 2], $this->json()['rating']);

        $this->post('/gry/celeste/ocena', ['value' => 4]);
        self::assertSame(['average' => 4.5, 'count' => 2, 'userRating' => 4], $this->json()['rating']);
        self::assertSame($ratings + 1, $this->total(GameRating::class));
    }

    public function testRatingOutOfRangeAndUnknownGame(): void
    {
        $this->logIn('dev');

        $this->post('/gry/celeste/ocena', ['value' => 6]);
        self::assertResponseStatusCodeSame(422);
        $this->post('/gry/nie-ma/ocena', ['value' => 3]);
        self::assertResponseStatusCodeSame(404);
    }

    public function testCommentIsListedAndOnlyTheAuthorOrAnAdminDeletesIt(): void
    {
        $this->logIn('dev');
        $this->post('/gry/celeste/komentarze', ['content' => '  Dobra gra  ']);
        self::assertResponseIsSuccessful();

        $comment = $this->commentsOf('celeste')[0];
        self::assertSame('Dobra gra', $comment['content']);
        self::assertTrue($comment['canDelete']);

        $this->logIn('dev2');
        self::assertFalse($this->commentsOf('celeste')[0]['canDelete']);
        $this->post($comment['deleteUrl']);
        self::assertResponseStatusCodeSame(403);
        self::assertCount(1, $this->commentsOf('celeste'));

        $this->logIn('admin');
        $this->post($comment['deleteUrl']);
        self::assertResponseIsSuccessful();
        self::assertCount(0, $this->commentsOf('celeste'));
    }

    #[DataProvider('invalidComments')]
    public function testInvalidComment(string $content): void
    {
        $this->logIn('dev');
        $comments = $this->total(GameComment::class);

        $this->post('/gry/celeste/komentarze', ['content' => $content]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame($comments, $this->total(GameComment::class));
    }

    /** @return iterable<string, array{string}> */
    public static function invalidComments(): iterable
    {
        yield 'blank' => ['   '];
        yield 'too long' => [str_repeat('a', 1001)];
    }

    public function testGuestReportIsSavedAndSentToSupport(): void
    {
        $reports = $this->total(GameReport::class);

        $this->post('/gry/celeste/zgloszenia', $this->report());

        self::assertResponseIsSuccessful();
        self::assertSame($reports + 1, $this->total(GameReport::class));
        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);
        self::assertEmailAddressContains($email, 'To', 'support@poziomjeden.pl');
        self::assertEmailAddressContains($email, 'Reply-To', 'gosc@example.com');
    }

    public function testHoneypotAndInvalidReportSaveNothing(): void
    {
        $reports = $this->total(GameReport::class);

        $this->post('/gry/celeste/zgloszenia', ['website' => 'http://spam.example'] + $this->report());
        self::assertResponseIsSuccessful();
        $this->post('/gry/celeste/zgloszenia', ['reason' => 'zly-powod'] + $this->report());
        self::assertResponseStatusCodeSame(422);

        self::assertSame($reports, $this->total(GameReport::class));
        self::assertEmailCount(0);
    }

    public function testOnlyAnAdminResolvesReports(): void
    {
        $this->logIn('admin');
        $open = array_values(array_filter($this->props('/admin')['reports'], static fn (array $report): bool => !$report['resolved']));
        self::assertCount(1, $open);

        $this->logIn('dev');
        $this->post($open[0]['resolveUrl']);
        self::assertResponseStatusCodeSame(403);

        $this->logIn('admin');
        $this->post($open[0]['resolveUrl']);
        self::assertResponseRedirects('/admin');
        self::assertSame([true, true], array_column($this->props('/admin')['reports'], 'resolved'));
    }

    public function testWrongCsrfTokenIsRejected(): void
    {
        $this->logIn('dev');

        foreach (['/gry/celeste/ocena', '/gry/celeste/komentarze', '/gry/celeste/zgloszenia'] as $url) {
            $this->client->request('POST', $url, ['_csrf_token' => 'wrong'], server: ['HTTP_SEC_FETCH_SITE' => 'cross-site']);
            self::assertResponseStatusCodeSame(403);
        }
    }

    public function testReportRateLimit(): void
    {
        for ($i = 0; $i < 5; ++$i) {
            $this->post('/gry/celeste/zgloszenia', $this->report());
            self::assertResponseIsSuccessful();
        }

        $this->post('/gry/celeste/zgloszenia', $this->report());
        self::assertResponseStatusCodeSame(429);
    }

    #[TestWith(['/gry/celeste/ocena', ['value' => 3]])]
    #[TestWith(['/gry/celeste/komentarze', ['content' => 'Treść']])]
    public function testRatingAndCommentRateLimit(string $url, array $data): void
    {
        $this->logIn('dev');
        for ($i = 0; $i < 10; ++$i) {
            $this->post($url, $data);
            self::assertResponseIsSuccessful();
        }

        $this->post($url, $data);
        self::assertResponseStatusCodeSame(429);
    }

    /**
     * @param array<string, string|int> $data
     */
    private function post(string $url, array $data = []): void
    {
        $this->client->request('POST', $url, $data + ['_csrf_token' => 'csrf-token']);
    }

    private function logIn(string $name): void
    {
        $user = static::getContainer()->get(UserRepositoryInterface::class)->findOneByEmail($name.'@poziomjeden.pl');
        self::assertNotNull($user);
        $this->client->loginUser($user);
    }

    /** @param class-string $entity */
    private function total(string $entity): int
    {
        return static::getContainer()->get(EntityManagerInterface::class)->getRepository($entity)->count();
    }

    /** @return array<string, mixed> */
    private function props(string $url): array
    {
        $crawler = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();

        return $this->reactProps($crawler);
    }

    /** @return list<array<string, mixed>> */
    private function commentsOf(string $slug): array
    {
        return $this->props('/gry/'.$slug)['comments']['items'];
    }

    /** @return array<string, mixed> */
    private function json(): array
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }

    /** @return array<string, string> */
    private function report(): array
    {
        return ['reason' => 'blad', 'description' => 'Zła data premiery.', 'contactEmail' => 'gosc@example.com'];
    }
}

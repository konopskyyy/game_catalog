<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Catalog\Game\Application\Port\MediaStorageInterface;
use App\Catalog\Game\Domain\Repository\GameRepositoryInterface;
use App\Tests\Support\DatabaseTransaction;
use App\Tests\Support\InMemoryMediaStorage;
use App\Tests\Support\ReactPropsTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class GameMediaTest extends WebTestCase
{
    use DatabaseTransaction;
    use ReactPropsTrait;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private KernelBrowser $client;
    private InMemoryMediaStorage $storage;
    private string $token;

    #[\Override]
    protected function setUp(): void
    {
        $this->client = static::createClient([], ['HTTP_SEC_FETCH_SITE' => 'same-origin']);
        $this->client->disableReboot();
        $this->beginTransaction();

        // Psalm reads the dev container, where the interface is the S3 storage.
        /** @var object $storage */
        $storage = static::getContainer()->get(MediaStorageInterface::class);
        self::assertInstanceOf(InMemoryMediaStorage::class, $storage);
        $this->storage = $storage;

        $user = static::getContainer()->get(UserRepositoryInterface::class)->findOneByEmail('admin@poziomjeden.pl');
        self::assertNotNull($user);
        $this->client->loginUser($user);
        $this->token = $this->props('/panel/gry/nowa')['csrfToken'];
    }

    public function testMediaAreStoredShownRemovedAndDeletedWithTheGame(): void
    {
        $id = $this->create([$this->upload((string) base64_decode(self::PNG), 'a.png'), $this->upload("\0\0\0\x18ftypmp42\0\0\0\0mp42isom", 'b.mp4')]);

        $media = $this->props('/gry/media-game')['media'];
        self::assertSame(['image', 'video'], array_column($media, 'type'));
        self::assertStringStartsWith('/media/'.$id.'/', $media[0]['url']);
        self::assertCount(2, $this->storage->files);

        $saved = $this->props('/panel/gry/'.$id.'/edycja')['game']['media'];
        $this->client->request('POST', '/panel/api/gry/'.$id, ['removeMedia' => [$saved[0]['id']]] + $this->fields());
        self::assertResponseIsSuccessful();
        self::assertSame(['video'], array_column($this->props('/gry/media-game')['media'], 'type'));
        self::assertCount(1, $this->storage->files);

        $this->client->request('POST', '/panel/api/gry/'.$id.'/usun', ['_csrf_token' => $this->token]);
        self::assertResponseIsSuccessful();
        self::assertSame([], $this->storage->files);
    }

    public function testOtherFileTypesAreRejected(): void
    {
        $this->client->request('POST', '/panel/api/gry', $this->fields(), ['media' => [$this->upload('<svg xmlns="http://www.w3.org/2000/svg"/>', 'a.svg')]]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame([], $this->storage->files);
    }

    public function testAGameHasAtMostEightMedia(): void
    {
        $png = (string) base64_decode(self::PNG);
        $this->client->request('POST', '/panel/api/gry', $this->fields(), ['media' => array_map(fn (int $i): UploadedFile => $this->upload($png, $i.'.png'), range(1, 9))]);

        self::assertResponseStatusCodeSame(422);
        self::assertNull(static::getContainer()->get(GameRepositoryInterface::class)->findBySlug('media-game'));
    }

    /** @param list<UploadedFile> $media */
    private function create(array $media): string
    {
        $this->client->request('POST', '/panel/api/gry', $this->fields(), ['media' => $media]);
        self::assertResponseStatusCodeSame(201);

        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR)['id'];
    }

    private function upload(string $content, string $name): UploadedFile
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'media');
        file_put_contents($file, $content);

        return new UploadedFile($file, $name, null, null, true);
    }

    /** @return array<string, mixed> */
    private function props(string $url): array
    {
        $crawler = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();

        return $this->reactProps($crawler);
    }

    /** @return array<string, mixed> */
    private function fields(): array
    {
        return ['_csrf_token' => $this->token, 'title' => 'Media game', 'slug' => 'media-game', 'tagline' => 'Tagline', 'description' => 'Description', 'developer' => 'Developer', 'types' => ['action'], 'releaseDate' => '2026-01-02'];
    }
}

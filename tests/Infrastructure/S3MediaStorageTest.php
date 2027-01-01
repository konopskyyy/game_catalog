<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure;

use App\Catalog\Game\Infrastructure\Storage\S3MediaStorage;
use AsyncAws\Core\Credentials\NullProvider;
use AsyncAws\S3\S3Client;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Mime\MimeTypes;

final class S3MediaStorageTest extends TestCase
{
    /** @var list<string> */
    private array $requests = [];

    public function testStoreCreatesTheMissingBucketAndDeleteRemovesTheObject(): void
    {
        $storage = $this->storage([404, 200, 200, 204]);
        $file = (string) tempnam(sys_get_temp_dir(), 's3');
        file_put_contents($file, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        $path = $storage->store(new \SplFileInfo($file), 'game');
        $storage->delete($path);

        self::assertMatchesRegularExpression('#^game/[a-f0-9]{16}\.png$#', $path);
        self::assertSame(['HEAD /media', 'PUT /media', 'PUT /media/'.$path, 'DELETE /media/'.$path], $this->requests);
    }

    public function testOtherContentIsNotStored(): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 's3');
        file_put_contents($file, 'text');

        $this->expectException(\InvalidArgumentException::class);
        $this->storage([])->store(new \SplFileInfo($file), 'game');
    }

    /** @param list<int> $statuses */
    private function storage(array $statuses): S3MediaStorage
    {
        $client = new MockHttpClient(function (string $method, string $url) use (&$statuses): MockResponse {
            $this->requests[] = $method.' '.(string) parse_url($url, \PHP_URL_PATH);

            return new MockResponse('', ['http_code' => array_shift($statuses) ?? 500]);
        });
        $s3 = new S3Client(['endpoint' => 'http://s3.test', 'pathStyleEndpoint' => 'true', 'region' => 'us-east-1'], new NullProvider(), $client);

        return new S3MediaStorage($s3, MimeTypes::getDefault(), 'media');
    }
}

<?php

declare(strict_types=1);

namespace App\Catalog\Game\Infrastructure\Storage;

use App\Catalog\Game\Application\Port\MediaStorageInterface;
use AsyncAws\S3\S3Client;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mime\MimeTypesInterface;

final class S3MediaStorage implements MediaStorageInterface
{
    private const EXTENSIONS = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
    ];

    public function __construct(
        private readonly S3Client $s3,
        private readonly MimeTypesInterface $mimeTypes,
        #[Autowire(env: 'S3_BUCKET')]
        private readonly string $bucket,
    ) {
    }

    #[\Override]
    public function store(\SplFileInfo $file, string $directory): string
    {
        // The type and the extension come from the content, never from the client.
        $mimeType = (string) $this->mimeTypes->guessMimeType($file->getPathname());
        $extension = self::EXTENSIONS[$mimeType] ?? throw new \InvalidArgumentException('Unsupported media type.');
        $path = \sprintf('%s/%s.%s', $directory, bin2hex(random_bytes(8)), $extension);

        if (!$this->s3->bucketExists(['Bucket' => $this->bucket])->isSuccess()) {
            $this->s3->createBucket(['Bucket' => $this->bucket])->resolve();
        }

        $body = fopen($file->getPathname(), 'r') ?: throw new \RuntimeException('Cannot read the uploaded file.');
        $this->s3->putObject(['Bucket' => $this->bucket, 'Key' => $path, 'Body' => $body, 'ContentType' => $mimeType])->resolve();

        return $path;
    }

    #[\Override]
    public function delete(string $path): void
    {
        $this->s3->deleteObject(['Bucket' => $this->bucket, 'Key' => $path])->resolve();
    }
}

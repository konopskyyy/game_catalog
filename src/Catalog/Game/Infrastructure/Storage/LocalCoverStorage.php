<?php

declare(strict_types=1);

namespace App\Catalog\Game\Infrastructure\Storage;

use App\Catalog\Game\Application\Port\CoverStorageInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mime\MimeTypesInterface;

final class LocalCoverStorage implements CoverStorageInterface
{
    public const MAX_SIZE = 2_000_000;
    public const EXTENSIONS = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/svg+xml' => 'svg'];
    private const DIRECTORY = 'uploads/covers';

    public function __construct(
        private readonly MimeTypesInterface $mimeTypes,
        #[Autowire('%kernel.project_dir%/public')]
        private readonly string $publicDir,
    ) {
    }

    #[\Override]
    public function store(\SplFileInfo $file, string $slug): string
    {
        // The extension comes from the content, never from the name sent by the client.
        $extension = self::EXTENSIONS[$this->mimeTypes->guessMimeType($file->getPathname())] ?? null;
        if (null === $extension || $file->getSize() > self::MAX_SIZE) {
            throw new \InvalidArgumentException('The cover must be a PNG, JPEG, WebP or SVG image of 2 MB at most.');
        }

        $directory = $this->publicDir.'/'.self::DIRECTORY;
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException(\sprintf('Cannot create "%s".', $directory));
        }

        $path = \sprintf('%s/%s-%s.%s', self::DIRECTORY, $slug, bin2hex(random_bytes(6)), $extension);
        // The source is an uploaded file and the slug of the target name is validated.
        /** @psalm-suppress TaintedFile */
        $copied = copy($file->getPathname(), $this->publicDir.'/'.$path);
        if (!$copied) {
            throw new \RuntimeException('Cannot save the cover.');
        }

        return $path;
    }

    #[\Override]
    public function delete(string $path): void
    {
        if (!str_starts_with($path, self::DIRECTORY.'/')) {
            return;
        }

        $file = $this->publicDir.'/'.self::DIRECTORY.'/'.basename($path);
        if (is_file($file)) {
            // basename() keeps the file inside the covers directory.
            /** @psalm-suppress TaintedFile */
            $removed = unlink($file);
            if (!$removed) {
                throw new \RuntimeException('Cannot delete the cover.');
            }
        }
    }
}

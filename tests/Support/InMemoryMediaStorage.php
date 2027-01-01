<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Catalog\Game\Application\Port\MediaStorageInterface;

/**
 * Keeps tests away from the object storage.
 */
final class InMemoryMediaStorage implements MediaStorageInterface
{
    /** @var array<string, true> */
    public array $files = [];

    #[\Override]
    public function store(\SplFileInfo $file, string $directory): string
    {
        $extension = str_starts_with((string) mime_content_type($file->getPathname()), 'video/') ? 'mp4' : 'png';
        $path = \sprintf('%s/%d.%s', $directory, \count($this->files), $extension);
        $this->files[$path] = true;

        return $path;
    }

    #[\Override]
    public function delete(string $path): void
    {
        unset($this->files[$path]);
    }
}

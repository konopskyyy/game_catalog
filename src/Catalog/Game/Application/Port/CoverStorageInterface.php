<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\Port;

interface CoverStorageInterface
{
    /**
     * @return string the path to store in Game::$coverImage
     */
    public function store(\SplFileInfo $file, string $slug): string;

    /**
     * Deletes an uploaded cover. Other paths, such as fixture covers, are ignored.
     */
    public function delete(string $path): void;
}

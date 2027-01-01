<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\Port;

interface MediaStorageInterface
{
    /**
     * @return string the path of the stored file
     */
    public function store(\SplFileInfo $file, string $directory): string;

    public function delete(string $path): void;
}

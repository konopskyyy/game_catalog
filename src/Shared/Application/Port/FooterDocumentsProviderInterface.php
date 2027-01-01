<?php

declare(strict_types=1);

namespace App\Shared\Application\Port;

interface FooterDocumentsProviderInterface
{
    /**
     * @return list<array{slug: string, title: string, url: string, paragraphs: list<string>}>
     */
    public function documents(): array;
}

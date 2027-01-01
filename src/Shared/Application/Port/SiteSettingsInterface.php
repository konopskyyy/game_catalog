<?php

declare(strict_types=1);

namespace App\Shared\Application\Port;

interface SiteSettingsInterface
{
    public function patroniteUrl(): ?string;

    /**
     * @return array{ga4Id: string, gtmId: string, metaPixelId: string, hotjarId: string, clarityId: string}
     */
    public function analytics(): array;
}

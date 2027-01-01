<?php

declare(strict_types=1);

namespace App\Settings\Presentation;

use App\Settings\Application\GetSettings\GetSettingsQuery;
use App\Shared\Application\Port\QueryBusInterface;
use App\Shared\Application\Port\SiteSettingsInterface;

final class SiteSettingsProvider implements SiteSettingsInterface
{
    public function __construct(private readonly QueryBusInterface $queries)
    {
    }

    #[\Override]
    public function patroniteUrl(): ?string
    {
        $settings = $this->queries->ask(new GetSettingsQuery());
        $url = $settings->patroniteUrl;

        return '' !== $url && 1 === preg_match('~^https?://[^\s]+$~', $url) ? $url : null;
    }

    #[\Override]
    public function analytics(): array
    {
        $settings = $this->queries->ask(new GetSettingsQuery());

        return [
            'ga4Id' => $this->valid($settings->ga4Id, '/^G-[A-Z0-9]{4,32}$/'),
            'gtmId' => $this->valid($settings->gtmId, '/^GTM-[A-Z0-9]{4,16}$/'),
            'metaPixelId' => $this->valid($settings->metaPixelId, '/^\d{5,20}$/'),
            'hotjarId' => $this->valid($settings->hotjarId, '/^\d{1,12}$/'),
            'clarityId' => $this->valid($settings->clarityId, '/^[A-Za-z0-9]{5,32}$/'),
        ];
    }

    /**
     * @param non-empty-string $pattern
     */
    private function valid(string $value, string $pattern): string
    {
        return 1 === preg_match($pattern, $value) ? $value : '';
    }
}

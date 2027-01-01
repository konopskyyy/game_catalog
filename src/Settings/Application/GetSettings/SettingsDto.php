<?php

declare(strict_types=1);

namespace App\Settings\Application\GetSettings;

final readonly class SettingsDto
{
    public function __construct(
        public string $ga4Id = '',
        public string $gtmId = '',
        public string $metaPixelId = '',
        public string $hotjarId = '',
        public string $clarityId = '',
        public string $googleSiteVerification = '',
        public string $patroniteUrl = '',
    ) {
    }

    /**
     * @param array<string, string> $values
     */
    public static function fromMap(array $values): self
    {
        return new self(
            $values['analytics.ga4_id'] ?? '',
            $values['analytics.gtm_id'] ?? '',
            $values['analytics.meta_pixel_id'] ?? '',
            $values['analytics.hotjar_id'] ?? '',
            $values['analytics.clarity_id'] ?? '',
            $values['integrations.google_site_verification'] ?? '',
            $values['support.patronite_url'] ?? '',
        );
    }
}

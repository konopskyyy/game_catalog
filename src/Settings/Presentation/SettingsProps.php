<?php

declare(strict_types=1);

namespace App\Settings\Presentation;

use App\Settings\Application\GetSettings\GetSettingsQuery;
use App\Shared\Application\Port\AdminSettingsProviderInterface;
use App\Shared\Application\Port\QueryBusInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class SettingsProps implements AdminSettingsProviderInterface
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly UrlGeneratorInterface $urls,
        private readonly CsrfTokenManagerInterface $tokens,
    ) {
    }

    #[\Override]
    public function adminProps(): array
    {
        $settings = $this->queries->ask(new GetSettingsQuery());

        return [
            'settings' => [
                'ga4Id' => $settings->ga4Id,
                'gtmId' => $settings->gtmId,
                'metaPixelId' => $settings->metaPixelId,
                'hotjarId' => $settings->hotjarId,
                'clarityId' => $settings->clarityId,
                'googleSiteVerification' => $settings->googleSiteVerification,
                'patroniteUrl' => $settings->patroniteUrl,
            ],
            'settingsSaveUrl' => $this->urls->generate('admin_settings_update'),
            'settingsCsrfToken' => $this->tokens->getToken('settings')->getValue(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Settings\Presentation\Twig;

use App\Settings\Application\GetSettings\GetSettingsQuery;
use App\Settings\Application\GetSettings\SettingsDto;
use App\Shared\Application\Port\QueryBusInterface;
use Twig\Attribute\AsTwigFunction;
use Twig\Markup;

final class SettingsExtension
{
    public function __construct(private readonly QueryBusInterface $queries)
    {
    }

    #[AsTwigFunction('google_site_verification_meta')]
    public function googleSiteVerificationMeta(): Markup
    {
        $settings = $this->settings();

        if (1 !== preg_match('/^[A-Za-z0-9_-]{10,100}$/', $settings->googleSiteVerification)) {
            return new Markup('', 'UTF-8');
        }

        $value = htmlspecialchars($settings->googleSiteVerification, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');

        return new Markup('<meta name="google-site-verification" content="'.$value.'">', 'UTF-8');
    }

    private function settings(): SettingsDto
    {
        return $this->queries->ask(new GetSettingsQuery());
    }
}

<?php

declare(strict_types=1);

namespace App\Settings\Application\UpdateSettings;

use Symfony\Component\Validator\Constraints as Assert;

final class UpdateSettingsCommand
{
    #[Assert\Regex(pattern: '/^$|^G-[A-Z0-9]{4,32}$/', message: 'Podaj poprawny identyfikator Google Analytics (np. G-ABC123XYZ).')]
    public readonly string $ga4Id;

    #[Assert\Regex(pattern: '/^$|^GTM-[A-Z0-9]{4,16}$/', message: 'Podaj poprawny identyfikator Google Tag Manager (np. GTM-ABC123).')]
    public readonly string $gtmId;

    #[Assert\Regex(pattern: '/^$|^\d{5,20}$/', message: 'Podaj poprawny identyfikator Meta Pixel (same cyfry).')]
    public readonly string $metaPixelId;

    #[Assert\Regex(pattern: '/^$|^\d{1,12}$/', message: 'Podaj poprawny identyfikator Hotjar (same cyfry).')]
    public readonly string $hotjarId;

    #[Assert\Regex(pattern: '/^$|^[A-Za-z0-9]{5,32}$/', message: 'Podaj poprawny identyfikator Microsoft Clarity.')]
    public readonly string $clarityId;

    #[Assert\Regex(pattern: '/^$|^[A-Za-z0-9_-]{10,100}$/', message: 'Podaj poprawny kod weryfikacyjny Google Search Console.')]
    public readonly string $googleSiteVerification;

    #[Assert\Regex(pattern: '~^$|^https?://[^\s]+$~', message: 'Podaj pełny adres URL zaczynający się od https://.')]
    #[Assert\Length(max: 255, maxMessage: 'Adres jest za długi.')]
    public readonly string $patroniteUrl;

    public function __construct(
        string $ga4Id,
        string $gtmId,
        string $metaPixelId,
        string $hotjarId,
        string $clarityId,
        string $googleSiteVerification,
        string $patroniteUrl,
    ) {
        $this->ga4Id = strtoupper(trim($ga4Id));
        $this->gtmId = strtoupper(trim($gtmId));
        $this->metaPixelId = trim($metaPixelId);
        $this->hotjarId = trim($hotjarId);
        $this->clarityId = trim($clarityId);
        $this->googleSiteVerification = trim($googleSiteVerification);
        $this->patroniteUrl = trim($patroniteUrl);
    }
}

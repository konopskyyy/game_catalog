<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Settings\Domain\Entity\Setting;
use App\Settings\Domain\Repository\SettingRepositoryInterface;
use App\Tests\Support\DatabaseTransaction;
use App\Tests\Support\ReactPropsTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class SettingsControllerTest extends WebTestCase
{
    use DatabaseTransaction;
    use ReactPropsTrait;

    private KernelBrowser $client;

    #[\Override]
    protected function setUp(): void
    {
        $this->client = static::createClient([], ['HTTP_SEC_FETCH_SITE' => 'same-origin']);
        $this->client->disableReboot();
        $this->beginTransaction();
    }

    public function testAdminSeesSettingsAndCanSaveThem(): void
    {
        $this->logIn('admin');
        $this->client->request('GET', '/admin');
        self::assertResponseIsSuccessful();
        $props = $this->reactProps($this->client->getCrawler());

        self::assertSame([
            'ga4Id' => '',
            'gtmId' => '',
            'metaPixelId' => '',
            'hotjarId' => '',
            'clarityId' => '',
            'googleSiteVerification' => '',
            'patroniteUrl' => 'https://patronite.pl/',
        ], $props['settings']);
        self::assertSame([
            'ga4Id' => '',
            'gtmId' => '',
            'metaPixelId' => '',
            'hotjarId' => '',
            'clarityId' => '',
        ], $props['analytics']);
        self::assertSame('/admin/ustawienia', $props['settingsSaveUrl']);
        self::assertSame('csrf-token', $props['settingsCsrfToken']);

        $this->saveSettings([
            'ga4Id' => ' g-abc123xyz ',
            'gtmId' => 'gtm-abc123',
            'metaPixelId' => '1234567890',
            'hotjarId' => '1234567',
            'clarityId' => 'abcdefghij',
            'googleSiteVerification' => 'abcdefghij-klmnopqrst',
            'patroniteUrl' => 'https://patronite.pl/poziomjeden',
        ]);

        self::assertResponseRedirects('/admin');
        $this->client->followRedirect();
        self::assertSame('Zapisano ustawienia analityki i integracji.', $this->reactProps($this->client->getCrawler())['flashes']['success'][0]);

        $client = $this->client;
        $client->request('GET', '/gry');
        self::assertResponseIsSuccessful();
        $html = (string) $client->getResponse()->getContent();
        $props = $this->reactProps($client->getCrawler());
        self::assertSame([
            'ga4Id' => 'G-ABC123XYZ',
            'gtmId' => 'GTM-ABC123',
            'metaPixelId' => '1234567890',
            'hotjarId' => '1234567',
            'clarityId' => 'abcdefghij',
        ], $props['analytics']);
        $trackingMarkers = [
            'googletagmanager.com/gtag/js',
            'googletagmanager.com/gtm.js',
            'googletagmanager.com/ns.html',
            "fbq('init'",
            'facebook.com/tr',
            'hjid:1234567',
            'clarity.ms/tag',
        ];
        foreach ($trackingMarkers as $trackingMarker) {
            self::assertStringNotContainsString($trackingMarker, $html);
        }
        self::assertStringNotContainsString("'G-ABC123XYZ'", $html);
        self::assertStringNotContainsString("'GTM-ABC123'", $html);
        self::assertStringNotContainsString('hjid:1234567', $html);
        self::assertStringContainsString('<meta name="google-site-verification" content="abcdefghij-klmnopqrst">', $html);
        self::assertSame('https://patronite.pl/poziomjeden', $props['footer']['patroniteUrl']);
    }

    public function testClearingSettingsRemovesScriptsAndPatroniteLink(): void
    {
        $this->logIn('admin');
        $this->saveSettings([
            'ga4Id' => 'G-ABC123XYZ',
            'patroniteUrl' => 'https://patronite.pl/poziomjeden',
        ]);
        $this->saveSettings([]);

        $this->client->request('GET', '/gry');
        $html = (string) $this->client->getResponse()->getContent();
        $props = $this->reactProps($this->client->getCrawler());
        self::assertStringNotContainsString('googletagmanager.com/gtag/js', $html);
        self::assertStringNotContainsString('patronite.pl/poziomjeden', $html);
        self::assertSame([
            'ga4Id' => '',
            'gtmId' => '',
            'metaPixelId' => '',
            'hotjarId' => '',
            'clarityId' => '',
        ], $props['analytics']);

        $values = static::getContainer()->get(SettingRepositoryInterface::class)->all();
        self::assertArrayNotHasKey('analytics.ga4_id', $values);
        self::assertArrayNotHasKey('support.patronite_url', $values);
    }

    public function testProviderFiltersUnsafeStoredIdentifiers(): void
    {
        $this->logIn('admin');
        $settings = static::getContainer()->get(SettingRepositoryInterface::class);
        $settings->save(new Setting(Setting::GA4_ID, 'G-<script>'));
        $settings->save(new Setting(Setting::GTM_ID, 'GTM-<script>'));
        $settings->save(new Setting(Setting::META_PIXEL_ID, 'abc123'));
        $settings->save(new Setting(Setting::HOTJAR_ID, '12x3'));
        $settings->save(new Setting(Setting::CLARITY_ID, 'bad id'));
        $settings->save(new Setting(Setting::GOOGLE_SITE_VERIFICATION, 'bad value!'));

        $this->client->request('GET', '/gry');
        self::assertResponseIsSuccessful();
        $props = $this->reactProps($this->client->getCrawler());
        $html = (string) $this->client->getResponse()->getContent();
        self::assertSame([
            'ga4Id' => '',
            'gtmId' => '',
            'metaPixelId' => '',
            'hotjarId' => '',
            'clarityId' => '',
        ], $props['analytics']);
        self::assertStringNotContainsString('G-&lt;script&gt;', $html);
        self::assertStringNotContainsString('google-site-verification', $html);
    }

    public function testInvalidSettingsAreRejected(): void
    {
        $this->logIn('admin');
        $this->saveSettings([
            'ga4Id' => 'G-INVALID-TOKEN',
            'metaPixelId' => 'abc',
            'patroniteUrl' => 'javascript:alert(1)',
        ]);

        self::assertResponseRedirects('/admin');
        $this->client->followRedirect();
        $props = $this->reactProps($this->client->getCrawler());
        self::assertContains('Podaj poprawny identyfikator Google Analytics (np. G-ABC123XYZ).', $props['flashes']['error']);
        self::assertContains('Podaj poprawny identyfikator Meta Pixel (same cyfry).', $props['flashes']['error']);
        self::assertContains('Podaj pełny adres URL zaczynający się od https://.', $props['flashes']['error']);
        self::assertSame('', $props['settings']['ga4Id']);
        self::assertSame('https://patronite.pl/', $props['settings']['patroniteUrl']);

        $this->client->request('GET', '/gry');
        $html = (string) $this->client->getResponse()->getContent();
        $props = $this->reactProps($this->client->getCrawler());
        self::assertSame([
            'ga4Id' => '',
            'gtmId' => '',
            'metaPixelId' => '',
            'hotjarId' => '',
            'clarityId' => '',
        ], $props['analytics']);
        self::assertStringNotContainsString('G-INVALID-TOKEN', $html);
        self::assertStringNotContainsString('javascript:', $html);
    }

    public function testOnlyAdminCanChangeSettings(): void
    {
        $this->client->request('POST', '/admin/ustawienia', ['ga4Id' => 'G-ABC123XYZ', '_csrf_token' => 'csrf-token']);
        self::assertResponseRedirects('/login');

        $this->logIn('dev');
        $this->client->request('POST', '/admin/ustawienia', ['ga4Id' => 'G-ABC123XYZ', '_csrf_token' => 'csrf-token']);
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', '/admin/ustawienia', ['ga4Id' => 'G-ABC123XYZ', '_csrf_token' => 'wrong']);
        self::assertResponseStatusCodeSame(403);
        self::assertArrayNotHasKey('analytics.ga4_id', static::getContainer()->get(SettingRepositoryInterface::class)->all());
    }

    public function testInvalidCsrfTokenForAdmin(): void
    {
        $this->logIn('admin');
        $this->client->request('POST', '/admin/ustawienia', ['ga4Id' => 'G-ABC123XYZ', '_csrf_token' => 'wrong']);

        self::assertResponseStatusCodeSame(403);
        self::assertArrayNotHasKey('analytics.ga4_id', static::getContainer()->get(SettingRepositoryInterface::class)->all());
    }

    /**
     * @param array<string, string> $values
     */
    private function saveSettings(array $values): void
    {
        $fields = $values + [
            'ga4Id' => '',
            'gtmId' => '',
            'metaPixelId' => '',
            'hotjarId' => '',
            'clarityId' => '',
            'googleSiteVerification' => '',
            'patroniteUrl' => '',
        ];

        $this->client->request('POST', '/admin/ustawienia', $fields + ['_csrf_token' => 'csrf-token']);
    }

    private function logIn(string $name): void
    {
        $user = static::getContainer()->get(UserRepositoryInterface::class)->findOneByEmail($name.'@poziomjeden.pl');
        self::assertNotNull($user);
        $this->client->loginUser($user);
    }
}

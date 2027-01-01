<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Tests\Support\ReactPropsTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class LegalControllerTest extends WebTestCase
{
    use ReactPropsTrait;

    public function testLegalPagesComeFromTheDatabase(): void
    {
        $client = static::createClient();

        foreach (['regulamin' => 'Regulamin', 'polityka-prywatnosci' => 'Polityka prywatności', 'polityka-cookies' => 'Polityka cookies'] as $slug => $title) {
            $crawler = $client->request('GET', '/dokumenty/'.$slug);

            self::assertResponseIsSuccessful();
            self::assertSame('LegalDocument', $this->reactComponent($crawler));
            $props = $this->reactProps($crawler);
            self::assertSame($title.' — Poziom Jeden', $props['title']);
            self::assertSame($slug, $props['document']['slug']);
            self::assertSame($title, $props['document']['title']);
            if ('regulamin' === $slug) {
                self::assertGreaterThanOrEqual(12, \count($props['document']['paragraphs']));
            } else {
                self::assertCount(3, $props['document']['paragraphs']);
                self::assertStringContainsString('Lorem ipsum', $props['document']['paragraphs'][0]);
            }
            self::assertCount(3, $props['footer']['documents']);
            $index = array_search($slug, array_column($props['footer']['documents'], 'slug'), true);
            self::assertIsInt($index);
            self::assertSame($props['document']['paragraphs'], $props['footer']['documents'][$index]['paragraphs']);
        }

        $client->request('GET', '/dokumenty/nie-istnieje');
        self::assertResponseStatusCodeSame(404);
    }

    public function testLegalPopupAndCookieConsentComponentsExist(): void
    {
        $dir = static::getContainer()->getParameter('kernel.project_dir').'/assets/react/controllers/';

        $layout = (string) file_get_contents($dir.'Layout.js');
        self::assertStringContainsString('LegalDocumentModal', $layout);
        self::assertStringContainsString('CookieConsent', $layout);
        self::assertStringContainsString('Ustawienia cookies', $layout);

        $modal = (string) file_get_contents($dir.'LegalDocumentModal.js');
        self::assertStringContainsString("role: 'dialog'", $modal);
        self::assertStringContainsString("'aria-modal': 'true'", $modal);
        self::assertStringContainsString("event.key === 'Escape'", $modal);

        $register = (string) file_get_contents($dir.'Register.js');
        self::assertStringContainsString('LegalDocumentLink', $register);
        self::assertStringNotContainsString('target: \'_blank\'', $register);

        $consent = (string) file_get_contents($dir.'CookieConsent.js');
        self::assertStringContainsString('poziomjeden.cookieConsent', $consent);
        self::assertStringContainsString('Akceptuj wszystkie', $consent);
        self::assertStringContainsString('Odrzuć wszystkie', $consent);
        self::assertStringContainsString('Zapisz wybór', $consent);
        self::assertStringContainsString('loadAnalyticsScripts', $consent);
        self::assertStringContainsString('loadMarketingScripts', $consent);
    }
}

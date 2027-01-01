<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Symfony\Component\DomCrawler\Crawler;

/**
 * Reads the component name and JSON props mounted by react_component().
 */
trait ReactPropsTrait
{
    private function reactComponent(Crawler $crawler): string
    {
        return (string) $crawler->filter('#app')->attr('data-symfony--ux-react--react-component-value');
    }

    /**
     * @return array<string, mixed>
     */
    private function reactProps(Crawler $crawler): array
    {
        $raw = $crawler->filter('#app')->attr('data-symfony--ux-react--react-props-value');
        self::assertNotNull($raw, 'The React props attribute is missing.');

        return json_decode($raw, true, flags: \JSON_THROW_ON_ERROR);
    }
}

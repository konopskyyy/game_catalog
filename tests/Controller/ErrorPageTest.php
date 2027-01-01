<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bridge\Twig\ErrorRenderer\TwigErrorRenderer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ErrorHandler\ErrorRenderer\HtmlErrorRenderer;

final class ErrorPageTest extends KernelTestCase
{
    public function testProductionShowsTheCustomPageWithoutDetails(): void
    {
        $html = $this->render(false);

        self::assertStringContainsString('Coś się zawiesiło', $html);
        self::assertStringContainsString('href="/gry"', $html);
        self::assertStringNotContainsString('tajny szczegół', $html);
    }

    public function testDebugModeKeepsTheSymfonyExceptionPage(): void
    {
        $html = $this->render(true);

        self::assertStringNotContainsString('<h1>Coś się zawiesiło</h1>', $html);
        self::assertStringContainsString('tajny szczegół', $html);
    }

    private function render(bool $debug): string
    {
        $renderer = new TwigErrorRenderer(static::getContainer()->get('twig'), new HtmlErrorRenderer($debug), $debug);

        return $renderer->render(new \RuntimeException('tajny szczegół'))->getAsString();
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReactControllersTest extends TestCase
{
    // UX React imports the default export of every file in this directory.
    // One missing default export stops the whole interface.
    #[DataProvider('controllers')]
    public function testControllerHasDefaultExport(string $path): void
    {
        self::assertMatchesRegularExpression('/^export default /m', (string) file_get_contents($path));
    }

    // Symfony rejects a stateless CSRF token without its cookie once the
    // session has used one, for example at login.
    #[DataProvider('communityForms')]
    public function testFetchSendsTheCsrfCookie(string $name): void
    {
        $source = (string) file_get_contents(\dirname(__DIR__, 2).'/assets/react/controllers/'.$name.'.js');

        self::assertStringContainsString('csrfFormData(', $source);
        self::assertStringNotContainsString("append('_csrf_token'", $source);
    }

    /** @return iterable<string, array{string}> */
    public static function communityForms(): iterable
    {
        yield 'rating' => ['GameRating'];
        yield 'comments' => ['GameComments'];
        yield 'report' => ['GameReport'];
    }

    /** @return iterable<string, array{string}> */
    public static function controllers(): iterable
    {
        foreach (glob(\dirname(__DIR__, 2).'/assets/react/controllers/*.js') ?: [] as $path) {
            yield basename($path) => [$path];
        }
    }
}

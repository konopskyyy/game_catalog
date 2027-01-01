<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LayerDependenciesTest extends TestCase
{
    private const MODULES = ['Auth', 'Blog', 'Catalog/Dictionary', 'Catalog/Game', 'Legal', 'Newsletter', 'Settings', 'Shared'];
    private const HTTP = ['Symfony\Component\HttpFoundation', 'Symfony\Component\HttpKernel'];
    private const FORBIDDEN_LAYERS = [
        'Domain' => ['Application', 'Infrastructure', 'Presentation'],
        'Application' => ['Infrastructure', 'Presentation'],
    ];

    #[DataProvider('provideLayers')]
    public function testDependenciesPointInwards(string $layer): void
    {
        $forbidden = self::HTTP;
        foreach (self::MODULES as $module) {
            foreach (self::FORBIDDEN_LAYERS[$layer] as $outer) {
                $forbidden[] = 'App\\'.str_replace('/', '\\', $module).'\\'.$outer;
            }
        }

        $violations = [];
        foreach (self::MODULES as $module) {
            $violations = [...$violations, ...$this->findImports($module.'/'.$layer, $forbidden)];
        }

        self::assertSame([], $violations);
    }

    public static function provideLayers(): iterable
    {
        yield 'Domain' => ['Domain'];
        yield 'Application' => ['Application'];
    }

    /**
     * @param list<string> $forbidden
     */
    #[DataProvider('provideModules')]
    public function testModulesDependOnlyOnAllowedModules(string $module, array $forbidden): void
    {
        self::assertSame([], $this->findImports($module, $forbidden));
    }

    public static function provideModules(): iterable
    {
        yield 'Auth' => ['Auth', ['App\Catalog', 'App\Blog', 'App\Legal', 'App\Newsletter', 'App\Settings']];
        yield 'Blog' => ['Blog', ['App\Auth', 'App\Catalog', 'App\Legal', 'App\Newsletter', 'App\Settings']];
        yield 'Dictionary' => ['Catalog/Dictionary', ['App\Catalog\Game', 'App\Auth', 'App\Blog', 'App\Legal', 'App\Newsletter', 'App\Settings']];
        yield 'Game' => ['Catalog/Game', ['App\Blog', 'App\Legal', 'App\Newsletter', 'App\Settings']];
        yield 'Legal' => ['Legal', ['App\Auth', 'App\Blog', 'App\Catalog', 'App\Newsletter', 'App\Settings']];
        yield 'Newsletter' => ['Newsletter', ['App\Auth', 'App\Blog', 'App\Catalog', 'App\Legal', 'App\Settings']];
        yield 'Settings' => ['Settings', ['App\Auth', 'App\Blog', 'App\Catalog', 'App\Legal', 'App\Newsletter']];
        yield 'Shared' => ['Shared', ['App\Auth', 'App\Blog', 'App\Catalog', 'App\Legal', 'App\Newsletter', 'App\Settings']];
    }

    public function testSourcesAreSplitIntoModules(): void
    {
        $source = \dirname(__DIR__, 2).'/src/';
        $directories = [...glob($source.'{Auth,Blog,Legal,Newsletter,Settings,Shared}', \GLOB_ONLYDIR | \GLOB_BRACE) ?: [], ...glob($source.'Catalog/*', \GLOB_ONLYDIR) ?: []];
        $modules = array_map(static fn (string $path): string => substr($path, \strlen($source)), $directories);

        self::assertEqualsCanonicalizing(self::MODULES, $modules);
        self::assertCount(7, glob($source.'*', \GLOB_ONLYDIR) ?: []);
    }

    /**
     * @param list<string> $forbidden
     *
     * @return list<string>
     */
    private function findImports(string $directory, array $forbidden): array
    {
        $path = \dirname(__DIR__, 2).'/src/'.$directory;
        // A module does not need every layer.
        if (!is_dir($path)) {
            return [];
        }

        $found = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS)) as $file) {
            preg_match_all('/^use\s+([^;]+);/m', (string) file_get_contents($file->getPathname()), $matches);
            foreach ($matches[1] as $import) {
                foreach ($forbidden as $prefix) {
                    if (str_starts_with($import, $prefix)) {
                        $found[] = $file->getFilename().': '.$import;
                    }
                }
            }
        }

        return $found;
    }
}

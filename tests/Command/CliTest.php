<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Tests\Support\DatabaseTransaction;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class CliTest extends KernelTestCase
{
    use DatabaseTransaction;

    #[\Override]
    protected function setUp(): void
    {
        self::bootKernel();
        $this->beginTransaction();
    }

    public function testLists(): void
    {
        self::assertStringContainsString('Hollow Knight', $this->execute('app:games:list')->getDisplay());
        self::assertStringContainsString('roguelike', $this->execute('app:dictionary:list', ['--key' => 'type'])->getDisplay());
    }

    public function testWrite(): void
    {
        $input = ['--owner' => 'dev@poziomjeden.pl', '--title' => 'CLI game', '--slug' => 'cli-game', '--tagline' => 'T', '--description' => 'D', '--developer' => 'Dev', '--type' => ['action'], '--release-date' => '2026-01-02'];

        $created = $this->execute('app:games:create', $input);
        $created->assertCommandIsSuccessful();
        preg_match('/ID ([0-9a-f-]{36})/', $created->getDisplay(), $match);

        $duplicate = $this->execute('app:games:create', $input);
        self::assertSame(1, $duplicate->getStatusCode());
        self::assertStringContainsString('już istnieje', $duplicate->getDisplay());
        self::assertSame(1, $this->execute('app:games:create', ['--slug' => 'other', '--type' => ['unknown']] + $input)->getStatusCode());

        $this->execute('app:games:update', ['id' => $match[1], '--title' => 'Renamed'])->assertCommandIsSuccessful();
        self::assertStringContainsString('Renamed', $this->execute('app:games:list')->getDisplay());

        $this->execute('app:games:delete', ['id' => $match[1]])->assertCommandIsSuccessful();
        self::assertSame(1, $this->execute('app:games:delete', ['id' => $match[1]])->getStatusCode());
    }

    private function execute(string $name, array $input = []): CommandTester
    {
        $tester = new CommandTester((new Application(self::$kernel))->find($name));
        $tester->execute($input);

        return $tester;
    }
}

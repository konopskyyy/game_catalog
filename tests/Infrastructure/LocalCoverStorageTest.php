<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure;

use App\Catalog\Game\Infrastructure\Storage\LocalCoverStorage;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Mime\MimeTypes;

final class LocalCoverStorageTest extends TestCase
{
    private string $directory;
    private LocalCoverStorage $storage;

    #[\Override]
    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/covers-'.bin2hex(random_bytes(4));
        mkdir($this->directory);
        $this->storage = new LocalCoverStorage(new MimeTypes(), $this->directory);
    }

    #[\Override]
    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->directory);
    }

    public function testStoresAndDeletes(): void
    {
        file_put_contents($source = $this->directory.'/source', '<svg xmlns="http://www.w3.org/2000/svg"/>');

        $path = $this->storage->store(new \SplFileInfo($source), 'my-game');

        self::assertMatchesRegularExpression('#^uploads/covers/my-game-[0-9a-f]{12}\.svg$#', $path);
        self::assertFileExists($this->directory.'/'.$path);
        $this->storage->delete($path);
        self::assertFileDoesNotExist($this->directory.'/'.$path);
    }

    public function testRejectsOtherFiles(): void
    {
        file_put_contents($source = $this->directory.'/source.png', '<?php echo 1;');

        $this->expectException(\InvalidArgumentException::class);
        $this->storage->store(new \SplFileInfo($source), 'my-game');
    }
}

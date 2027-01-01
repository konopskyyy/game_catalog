<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Tests\Support\ReactPropsTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class GameFormTagsTest extends WebTestCase
{
    use ReactPropsTrait;

    public function testFormKnowsTheTagsOfTheCatalog(): void
    {
        $client = static::createClient();
        $user = static::getContainer()->get(UserRepositoryInterface::class)->findOneByEmail('dev@poziomjeden.pl');
        self::assertNotNull($user);
        $client->loginUser($user);

        $tags = $this->reactProps($client->request('GET', '/panel/gry/nowa'))['knownTags'];

        self::assertIsArray($tags);
        self::assertContains('Pixel art', $tags);
        self::assertSame(array_values(array_unique($tags)), $tags);
    }
}

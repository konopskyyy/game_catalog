<?php

declare(strict_types=1);

namespace App\Tests\Domain;

use App\Auth\Domain\Entity\User;
use App\Catalog\Dictionary\Domain\Entity\DictionaryEntry;
use App\Catalog\Game\Domain\Entity\Game;
use App\Catalog\Game\Domain\Repository\GameRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class ModelTest extends KernelTestCase
{
    public function testFixtures(): void
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);

        self::assertSame(3, $em->getRepository(User::class)->count());
        self::assertSame(7, $em->getRepository(DictionaryEntry::class)->count());
        self::assertSame(12, $em->getRepository(Game::class)->count());
        self::assertSame(5, $em->getRepository(Game::class)->count(['featured' => true]));

        $counts = static::getContainer()->get(GameRepositoryInterface::class)->countByType();
        ksort($counts);
        self::assertSame(['action' => 5, 'metroidvania' => 2, 'platformer' => 1, 'roguelike' => 3, 'rpg' => 2, 'simulation' => 3, 'strategy' => 1], $counts);
    }

    public function testUserHasRequiredFieldsAndTheDefaultRole(): void
    {
        $properties = array_map(static fn (\ReflectionProperty $p): string => $p->getName(), (new \ReflectionClass(User::class))->getProperties());

        self::assertEqualsCanonicalizing(['id', 'email', 'password', 'roles', 'activationToken', 'activationExpiresAt', 'activatedAt'], $properties);
        self::assertSame(['ROLE_ADMIN', 'ROLE_USER'], (new User())->setRoles(['ROLE_ADMIN'])->getRoles());
    }

    public function testUserActivationState(): void
    {
        $user = new User();

        self::assertFalse($user->isActivated());
        self::assertNull($user->getActivationToken());

        $now = new \DateTimeImmutable('2027-01-01 12:00:00');
        $token = $user->beginActivation($now);
        self::assertSame(64, \strlen($token));
        self::assertSame($token, $user->getActivationToken());
        self::assertSame($token, $user->beginActivation($now->modify('+1 hour')));
        self::assertFalse($user->isActivationExpired($now->modify('+24 hours')));
        self::assertTrue($user->isActivationExpired($now->modify('+25 hours')));
        self::assertNotSame($token, $user->beginActivation($now->modify('+25 hours')));
        self::assertFalse($user->isActivated());

        $user->activate(new \DateTimeImmutable('2027-01-01'));
        self::assertTrue($user->isActivated());
        self::assertNull($user->getActivationToken());
    }

    public function testSettersRemoveDuplicates(): void
    {
        $game = (new Game())->setTypes(['roguelike', 'action', 'roguelike'])->setTags(['RPG', 'Pixel art', 'RPG']);

        self::assertSame(['roguelike', 'action'], $game->getTypes());
        self::assertSame(['RPG', 'Pixel art'], $game->getTags());
    }

    #[DataProvider('provideGames')]
    public function testGameValidation(Game $game, string $field, bool $invalid): void
    {
        self::assertSame($invalid, $this->hasViolation($game, $field));
    }

    public static function provideGames(): iterable
    {
        yield 'no types' => [new Game(), 'types', true];
        yield 'unknown type' => [(new Game())->setTypes(['unknown']), 'types', true];
        yield 'known type' => [(new Game())->setTypes(['action']), 'types', false];
        yield 'bad slug' => [(new Game())->setSlug('Hollow Knight'), 'slug', true];
        yield 'duplicate slug' => [(new Game())->setSlug('hollow-knight'), 'slug', true];
        yield 'no owner' => [new Game(), 'owner', true];
    }

    public function testDictionaryEntryIsUniquePerKey(): void
    {
        self::assertTrue($this->hasViolation(new DictionaryEntry('type', 'roguelike'), 'value'));
        self::assertFalse($this->hasViolation(new DictionaryEntry('other', 'roguelike'), 'value'));
    }

    private function hasViolation(object $entity, string $field): bool
    {
        foreach (static::getContainer()->get(ValidatorInterface::class)->validate($entity) as $violation) {
            if (str_starts_with($violation->getPropertyPath(), $field)) {
                return true;
            }
        }

        return false;
    }
}

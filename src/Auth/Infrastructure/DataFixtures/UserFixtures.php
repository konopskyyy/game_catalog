<?php

declare(strict_types=1);

namespace App\Auth\Infrastructure\DataFixtures;

use App\Auth\Domain\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserFixtures extends Fixture
{
    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    #[\Override]
    public function load(ObjectManager $manager): void
    {
        $accounts = [
            'admin@poziomjeden.pl' => ['admin12345', ['ROLE_ADMIN']],
            'dev@poziomjeden.pl' => ['dev12345', []],
            'dev2@poziomjeden.pl' => ['dev12345', []],
        ];

        foreach ($accounts as $email => [$password, $roles]) {
            $user = (new User())->setEmail($email)->setRoles($roles);
            $user->setPassword($this->hasher->hashPassword($user, $password));
            $user->activate(new \DateTimeImmutable());
            $manager->persist($user);
            $this->addReference($email, $user);
        }

        $manager->flush();
    }
}

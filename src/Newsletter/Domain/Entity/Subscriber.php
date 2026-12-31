<?php

declare(strict_types=1);

namespace App\Newsletter\Domain\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'newsletter_subscribers')]
class Subscriber
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $id;

    /** Secret part of the confirmation and unsubscribe links. */
    #[ORM\Column(length: 64, unique: true)]
    private string $token;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $confirmedAt = null;

    public function __construct(
        #[ORM\Column(length: 180, unique: true)]
        private string $email,
    ) {
        $this->id = Uuid::v7();
        $this->token = bin2hex(random_bytes(32));
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getToken(): string
    {
        return $this->token;
    }

    public function isConfirmed(): bool
    {
        return null !== $this->confirmedAt;
    }

    public function confirm(\DateTimeImmutable $at): void
    {
        $this->confirmedAt = $at;
    }
}

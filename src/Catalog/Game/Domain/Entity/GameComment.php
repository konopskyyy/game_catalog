<?php

declare(strict_types=1);

namespace App\Catalog\Game\Domain\Entity;

use App\Auth\Domain\Entity\User;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'game_comments')]
class GameComment
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $id;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Game $game;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $author;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(message: 'Treść komentarza nie może być pusta.')]
    #[Assert\Length(max: 1000, maxMessage: 'Komentarz może mieć najwyżej 1000 znaków.')]
    private string $content;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct(Game $game, User $author, string $content, ?\DateTimeImmutable $createdAt = null)
    {
        $this->id = Uuid::v7();
        $this->game = $game;
        $this->author = $author;
        $this->content = $content;
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getGame(): Game
    {
        return $this->game;
    }

    public function getAuthor(): User
    {
        return $this->author;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->author->getId()->equals($user->getId());
    }
}

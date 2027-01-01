<?php

declare(strict_types=1);

namespace App\Catalog\Game\Domain\Entity;

use App\Auth\Domain\Entity\User;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'game_reports')]
class GameReport
{
    public const REASONS = [
        'blad' => 'Błędne dane gry',
        'niedzialajacy-link' => 'Nie działa link',
        'nielegalna-tresc' => 'Nielegalna treść',
        'inne' => 'Inny powód',
    ];

    public const REASON_KEYS = ['blad', 'niedzialajacy-link', 'nielegalna-tresc', 'inne'];

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $id;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Game $game;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $reporter = null;

    #[ORM\Column(length: 60)]
    #[Assert\NotBlank]
    #[Assert\Choice(choices: self::REASON_KEYS)]
    private string $reason;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(message: 'Opisz problem, który zgłaszasz.')]
    #[Assert\Length(max: 4000, maxMessage: 'Opis zgłoszenia może mieć najwyżej 4000 znaków.')]
    private string $description;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: 'Podaj adres e-mail do kontaktu.')]
    #[Assert\Email(message: 'Podaj poprawny adres e-mail.')]
    #[Assert\Length(max: 180)]
    private string $contactEmail;

    #[ORM\Column]
    private bool $resolved = false;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $resolvedAt = null;

    public function __construct(
        Game $game,
        ?User $reporter,
        string $reason,
        string $description,
        string $contactEmail,
        ?\DateTimeImmutable $createdAt = null,
    ) {
        $this->id = Uuid::v7();
        $this->game = $game;
        $this->reporter = $reporter;
        $this->reason = $reason;
        $this->description = $description;
        $this->contactEmail = $contactEmail;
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

    public function getReporter(): ?User
    {
        return $this->reporter;
    }

    public function getReason(): string
    {
        return $this->reason;
    }

    public function getReasonLabel(): string
    {
        return self::REASONS[$this->reason] ?? $this->reason;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getContactEmail(): string
    {
        return $this->contactEmail;
    }

    public function isResolved(): bool
    {
        return $this->resolved;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getResolvedAt(): ?\DateTimeImmutable
    {
        return $this->resolvedAt;
    }

    public function resolve(\DateTimeImmutable $at): void
    {
        $this->resolved = true;
        $this->resolvedAt = $at;
    }
}

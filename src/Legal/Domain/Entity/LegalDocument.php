<?php

declare(strict_types=1);

namespace App\Legal\Domain\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'legal_documents')]
class LegalDocument
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $id;

    public function __construct(
        #[ORM\Column(length: 100, unique: true)]
        #[Assert\NotBlank]
        #[Assert\Length(max: 100)]
        #[Assert\Regex(pattern: '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', message: 'Adres dokumentu może zawierać tylko małe litery, cyfry i myślniki.')]
        private string $slug,
        #[ORM\Column(length: 180)]
        #[Assert\NotBlank]
        #[Assert\Length(max: 180)]
        private string $title,
        #[ORM\Column(type: 'text')]
        #[Assert\NotBlank]
        private string $content,
        #[ORM\Column(name: 'sort_order')]
        private int $sortOrder = 0,
        #[ORM\Column]
        private bool $published = true,
    ) {
        $this->id = Uuid::v7();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function isPublished(): bool
    {
        return $this->published;
    }
}

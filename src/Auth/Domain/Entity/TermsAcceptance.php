<?php

declare(strict_types=1);

namespace App\Auth\Domain\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * What a user accepted and when. It keeps a copy of the text, because the document can change later.
 */
#[ORM\Entity]
#[ORM\Table(name: 'terms_acceptances')]
class TermsAcceptance
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $id;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private User $user,
        #[ORM\Column(length: 100)]
        private string $documentSlug,
        #[ORM\Column(length: 180)]
        private string $documentTitle,
        #[ORM\Column(type: 'text')]
        private string $documentContent,
        #[ORM\Column]
        private \DateTimeImmutable $acceptedAt,
    ) {
        $this->id = Uuid::v7();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getDocumentSlug(): string
    {
        return $this->documentSlug;
    }

    public function getDocumentTitle(): string
    {
        return $this->documentTitle;
    }

    public function getDocumentContent(): string
    {
        return $this->documentContent;
    }

    public function getAcceptedAt(): \DateTimeImmutable
    {
        return $this->acceptedAt;
    }
}

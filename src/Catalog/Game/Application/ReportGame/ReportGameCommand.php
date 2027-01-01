<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\ReportGame;

use App\Catalog\Game\Domain\Entity\GameReport;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

final class ReportGameCommand
{
    #[Assert\NotBlank(message: 'Wybierz powód zgłoszenia.')]
    #[Assert\Choice(choices: GameReport::REASON_KEYS, message: 'Wybierz powód zgłoszenia.')]
    public readonly string $reason;

    #[Assert\NotBlank(message: 'Opisz problem, który zgłaszasz.')]
    #[Assert\Length(max: 4000, maxMessage: 'Opis zgłoszenia może mieć najwyżej 4000 znaków.')]
    public readonly string $description;

    #[Assert\NotBlank(message: 'Podaj adres e-mail do kontaktu.')]
    #[Assert\Email(message: 'Podaj poprawny adres e-mail.')]
    #[Assert\Length(max: 180, maxMessage: 'Adres e-mail jest za długi.')]
    public readonly string $contactEmail;

    public function __construct(
        public readonly string $slug,
        public readonly ?Uuid $reporterId,
        string $reason,
        string $description,
        string $contactEmail,
    ) {
        $this->reason = trim($reason);
        $this->description = trim($description);
        $this->contactEmail = mb_strtolower(trim($contactEmail));
    }
}

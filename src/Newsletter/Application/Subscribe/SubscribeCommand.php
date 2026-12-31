<?php

declare(strict_types=1);

namespace App\Newsletter\Application\Subscribe;

use Symfony\Component\Validator\Constraints as Assert;

final class SubscribeCommand
{
    #[Assert\NotBlank(message: 'Podaj adres e-mail.')]
    #[Assert\Email(message: 'Podaj poprawny adres e-mail.')]
    #[Assert\Length(max: 180, maxMessage: 'Adres e-mail jest za długi.')]
    public readonly string $email;

    public function __construct(string $email)
    {
        $this->email = mb_strtolower(trim($email));
    }
}

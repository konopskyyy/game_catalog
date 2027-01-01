<?php

declare(strict_types=1);

namespace App\Auth\Application\Register;

use Symfony\Component\Validator\Constraints as Assert;

final class RegisterCommand
{
    #[Assert\NotBlank(message: 'Podaj adres e-mail.')]
    #[Assert\Email(message: 'Podaj poprawny adres e-mail.')]
    #[Assert\Length(max: 180, maxMessage: 'Adres e-mail jest za długi.')]
    public readonly string $email;

    #[Assert\NotBlank(message: 'Podaj hasło.')]
    #[Assert\Length(min: 8, minMessage: 'Hasło musi mieć co najmniej 8 znaków.', max: 4096, maxMessage: 'Hasło jest za długie.')]
    public readonly string $password;

    public function __construct(
        string $email,
        string $password,
        #[Assert\IsTrue(message: 'Zaakceptuj regulamin, aby założyć konto.')]
        public readonly bool $termsAccepted,
    ) {
        $this->email = mb_strtolower(trim($email));
        $this->password = $password;
    }
}

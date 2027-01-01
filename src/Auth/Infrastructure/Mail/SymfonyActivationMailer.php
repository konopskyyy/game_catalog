<?php

declare(strict_types=1);

namespace App\Auth\Infrastructure\Mail;

use App\Auth\Application\Port\ActivationMailerInterface;
use App\Auth\Domain\Entity\User;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class SymfonyActivationMailer implements ActivationMailerInterface
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly UrlGeneratorInterface $urls,
        // Not the Host header of the request, which the sender of the request controls.
        #[Autowire(env: 'DEFAULT_URI')]
        private readonly string $baseUrl,
    ) {
    }

    #[\Override]
    public function sendActivation(User $user, string $token): void
    {
        $link = rtrim($this->baseUrl, '/').$this->urls->generate('app_register_activate', ['token' => $token]);
        $text = sprintf(
            "Ktoś (mamy nadzieję, że Ty) utworzył konto w Poziom Jeden na adres %s.\n\nAktywuj konto (odnośnik jest ważny 24 godziny):\n%s\n\nJeśli to nie Ty, zignoruj tę wiadomość.\n",
            $user->getEmail(),
            $link,
        );

        $this->mailer->send((new Email())->to($user->getEmail())->subject('Aktywuj konto w Poziom Jeden')->text($text));
    }
}

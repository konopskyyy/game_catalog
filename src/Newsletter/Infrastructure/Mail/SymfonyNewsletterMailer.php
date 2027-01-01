<?php

declare(strict_types=1);

namespace App\Newsletter\Infrastructure\Mail;

use App\Newsletter\Application\Port\NewsletterMailerInterface;
use App\Newsletter\Domain\Entity\Subscriber;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class SymfonyNewsletterMailer implements NewsletterMailerInterface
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
    public function sendConfirmation(Subscriber $subscriber): void
    {
        $this->send($subscriber, 'Potwierdź zapis na newsletter Poziom Jeden', sprintf(
            "Ktoś (mamy nadzieję, że Ty) zapisał ten adres na newsletter Poziom Jeden.\n\nPotwierdź zapis:\n%s\n\nJeśli to nie Ty, zignoruj tę wiadomość.\n",
            $this->link('newsletter_confirm', $subscriber),
        ));
    }

    #[\Override]
    public function sendWelcome(Subscriber $subscriber): void
    {
        $this->send($subscriber, 'Witaj w newsletterze Poziom Jeden', sprintf(
            "Twój zapis jest potwierdzony.\n\nAby się wypisać, otwórz:\n%s\n",
            $this->link('newsletter_unsubscribe', $subscriber),
        ));
    }

    #[\Override]
    public function sendUnsubscribeLink(Subscriber $subscriber): void
    {
        $this->send($subscriber, 'Wypis z newslettera Poziom Jeden', sprintf(
            "Ten adres jest na liście newslettera Poziom Jeden.\n\nAby się wypisać, otwórz:\n%s\n\nJeśli chcesz zostać, zignoruj tę wiadomość.\n",
            $this->link('newsletter_unsubscribe', $subscriber),
        ));
    }

    private function link(string $route, Subscriber $subscriber): string
    {
        return rtrim($this->baseUrl, '/').$this->urls->generate($route, ['token' => $subscriber->getToken()]);
    }

    private function send(Subscriber $subscriber, string $subject, string $text): void
    {
        $this->mailer->send((new Email())->to($subscriber->getEmail())->subject($subject)->text($text));
    }
}

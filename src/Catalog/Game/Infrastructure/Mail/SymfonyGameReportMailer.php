<?php

declare(strict_types=1);

namespace App\Catalog\Game\Infrastructure\Mail;

use App\Catalog\Game\Application\Port\GameReportMailerInterface;
use App\Catalog\Game\Domain\Entity\GameReport;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

final class SymfonyGameReportMailer implements GameReportMailerInterface
{
    public function __construct(
        private readonly MailerInterface $mailer,
        #[Autowire(env: 'SUPPORT_EMAIL')]
        private readonly string $supportEmail,
    ) {
    }

    #[\Override]
    public function send(GameReport $report): void
    {
        $game = $report->getGame();
        $reporter = $report->getReporter();

        $text = sprintf(
            "Zgłoszenie gry: %s (%s)\nPowód: %s\nE-mail kontaktowy: %s\nZgłaszający: %s\n\nOpis:\n%s\n",
            $game->getTitle(),
            $game->getSlug(),
            $report->getReasonLabel(),
            $report->getContactEmail(),
            $reporter?->getEmail() ?? 'gość',
            $report->getDescription(),
        );

        $this->mailer->send(
            (new Email())
                ->to($this->supportEmail)
                ->replyTo($report->getContactEmail())
                ->subject('Zgłoszenie gry: '.$game->getTitle())
                ->text($text),
        );
    }
}

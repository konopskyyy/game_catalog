<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\ReportGame;

use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Catalog\Game\Application\Port\GameReportMailerInterface;
use App\Catalog\Game\Domain\Entity\GameReport;
use App\Catalog\Game\Domain\Exception\GameNotFound;
use App\Catalog\Game\Domain\Repository\GameReportRepositoryInterface;
use App\Catalog\Game\Domain\Repository\GameRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Uid\Uuid;

#[AsMessageHandler(bus: 'command.bus')]
final class ReportGameHandler
{
    public function __construct(
        private readonly GameRepositoryInterface $games,
        private readonly UserRepositoryInterface $users,
        private readonly GameReportRepositoryInterface $reports,
        private readonly GameReportMailerInterface $mailer,
    ) {
    }

    public function __invoke(ReportGameCommand $command): Uuid
    {
        $game = $this->games->findBySlug($command->slug) ?? throw new GameNotFound();
        $reporter = null;
        if (null !== $command->reporterId) {
            $reporter = $this->users->findById($command->reporterId) ?? throw new \DomainException('Nie znaleziono użytkownika.');
        }

        $report = new GameReport($game, $reporter, $command->reason, $command->description, $command->contactEmail);
        $this->reports->save($report);
        $this->mailer->send($report);

        return $report->getId();
    }
}

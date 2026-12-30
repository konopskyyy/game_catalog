<?php

declare(strict_types=1);

namespace App\Catalog\Game\Presentation\Command;

use App\Catalog\Game\Application\DeleteGame\DeleteGameCommand;
use App\Shared\Application\Port\CommandBusInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Uid\Uuid;

#[AsCommand('app:games:delete', 'Usuwa grę')]
final class DeleteGameConsoleCommand
{
    public function __construct(private readonly CommandBusInterface $commands)
    {
    }

    public function __invoke(SymfonyStyle $io, #[Argument] Uuid $id): int
    {
        return GameCommandSupport::run($io, function () use ($id): string {
            $this->commands->dispatch(new DeleteGameCommand($id, actorId: null, isAdmin: true));

            return 'Usunięto grę.';
        });
    }
}

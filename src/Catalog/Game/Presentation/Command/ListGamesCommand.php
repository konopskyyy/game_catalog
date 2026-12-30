<?php

declare(strict_types=1);

namespace App\Catalog\Game\Presentation\Command;

use App\Catalog\Game\Application\ListPanelGames\ListPanelGamesQuery;
use App\Shared\Application\Port\QueryBusInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('app:games:list', 'Wypisuje gry z katalogu')]
final class ListGamesCommand
{
    public function __construct(private readonly QueryBusInterface $queries)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $io->table(['ID', 'Tytuł', 'Slug', 'Typy', 'Właściciel'], array_map(
            static fn ($g): array => [$g->id, $g->title, $g->slug, implode(', ', $g->types), $g->ownerEmail],
            $this->queries->ask(new ListPanelGamesQuery()),
        ));

        return Command::SUCCESS;
    }
}

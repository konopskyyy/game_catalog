<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Presentation\Command;

use App\Catalog\Dictionary\Application\ListDictionaryEntries\ListDictionaryEntriesQuery;
use App\Shared\Application\Port\QueryBusInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('app:dictionary:list', 'Wypisuje wpisy słownika')]
final class ListDictionaryCommand
{
    public function __construct(private readonly QueryBusInterface $queries)
    {
    }

    public function __invoke(SymfonyStyle $io, #[Option] string $key = 'type'): int
    {
        $io->table(['ID', 'Wartość', 'Etykieta'], array_map(
            static fn ($e): array => [$e->id, $e->value, $e->label],
            $this->queries->ask(new ListDictionaryEntriesQuery($key)),
        ));

        return Command::SUCCESS;
    }
}

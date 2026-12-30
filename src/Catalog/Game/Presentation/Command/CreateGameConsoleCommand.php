<?php

declare(strict_types=1);

namespace App\Catalog\Game\Presentation\Command;

use App\Auth\Application\GetUserIdByEmail\GetUserIdByEmailQuery;
use App\Catalog\Game\Application\CreateGame\CreateGameCommand;
use App\Shared\Application\Port\CommandBusInterface;
use App\Shared\Application\Port\QueryBusInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('app:games:create', 'Dodaje grę')]
final class CreateGameConsoleCommand
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly QueryBusInterface $queries,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option('E-mail właściciela')] string $owner = '',
        #[Option] string $title = '',
        #[Option] string $slug = '',
        #[Option] string $tagline = '',
        #[Option] string $description = '',
        #[Option] string $developer = '',
        #[Option('Można podać wiele razy')] array $type = [],
        #[Option('Można podać wiele razy')] array $tag = [],
        #[Option('RRRR-MM-DD')] string $releaseDate = '',
        #[Option] ?string $storeUrl = null,
        #[Option] bool $featured = false,
    ): int {
        $ownerId = $this->queries->ask(new GetUserIdByEmailQuery($owner));
        if (null === $ownerId) {
            $io->error('Nie znaleziono właściciela. Podaj jego e-mail w opcji --owner.');

            return Command::FAILURE;
        }

        return GameCommandSupport::run($io, fn (): string => \sprintf('Dodano grę o ID %s.', $this->commands->dispatch(new CreateGameCommand(
            $ownerId,
            title: $title,
            slug: $slug,
            tagline: $tagline,
            description: $description,
            developer: $developer,
            types: $type,
            tags: $tag,
            releaseDate: $releaseDate,
            storeUrl: $storeUrl,
            featured: $featured,
        ))));
    }
}

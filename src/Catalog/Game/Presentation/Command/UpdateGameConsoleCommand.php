<?php

declare(strict_types=1);

namespace App\Catalog\Game\Presentation\Command;

use App\Catalog\Game\Application\GetGameById\GetGameByIdQuery;
use App\Catalog\Game\Application\UpdateGame\UpdateGameCommand;
use App\Shared\Application\Port\CommandBusInterface;
use App\Shared\Application\Port\QueryBusInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Uid\Uuid;

#[AsCommand('app:games:update', 'Zmienia podane pola gry')]
final class UpdateGameConsoleCommand
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly QueryBusInterface $queries,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument] Uuid $id,
        #[Option] ?string $title = null,
        #[Option] ?string $slug = null,
        #[Option] ?string $tagline = null,
        #[Option] ?string $description = null,
        #[Option] ?string $developer = null,
        #[Option('Można podać wiele razy')] array $type = [],
        #[Option('Można podać wiele razy')] array $tag = [],
        #[Option('RRRR-MM-DD')] ?string $releaseDate = null,
        #[Option] ?string $storeUrl = null,
        #[Option] ?bool $featured = null,
    ): int {
        $game = $this->queries->ask(new GetGameByIdQuery($id));
        if (null === $game) {
            $io->error('Nie znaleziono gry.');

            return Command::FAILURE;
        }

        return GameCommandSupport::run($io, function () use ($game, $title, $slug, $tagline, $description, $developer, $type, $tag, $releaseDate, $storeUrl, $featured): string {
            $this->commands->dispatch(new UpdateGameCommand(
                $game->id,
                actorId: null,
                isAdmin: true,
                title: $title ?? $game->title,
                slug: $slug ?? $game->slug,
                tagline: $tagline ?? $game->tagline,
                description: $description ?? $game->description,
                developer: $developer ?? $game->developer,
                types: $type ?: $game->types,
                tags: $tag ?: $game->tags,
                releaseDate: $releaseDate ?? $game->releaseDate,
                storeUrl: $storeUrl ?? $game->storeUrl,
                featured: $featured ?? $game->featured,
            ));

            return 'Zapisano zmiany.';
        });
    }
}

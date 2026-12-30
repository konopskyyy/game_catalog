<?php

declare(strict_types=1);

namespace App\Catalog\Game\Presentation\Controller;

use App\Catalog\Dictionary\Application\ListDictionaryEntries\ListDictionaryEntriesQuery;
use App\Catalog\Game\Application\Common\GameDto;
use App\Shared\Application\Port\QueryBusInterface;
use Symfony\Component\Asset\Packages;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * Builds the props of the React components.
 */
final class PanelProps
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly UrlGeneratorInterface $urls,
        private readonly Packages $assets,
        private readonly CsrfTokenManagerInterface $tokens,
    ) {
    }

    /**
     * @param list<GameDto> $games
     */
    public function manager(array $games, bool $isAdmin): array
    {
        return [
            'games' => array_map($this->game(...), $games),
            'isAdmin' => $isAdmin,
            'types' => $this->types(),
            'csrfToken' => $this->token(),
            'listUrl' => $this->urls->generate('api_game_list'),
            'newUrl' => $this->urls->generate('panel_game_new'),
        ];
    }

    public function form(?GameDto $game = null): array
    {
        return [
            'game' => $game ? $this->game($game) : null,
            'types' => $this->types(),
            'csrfToken' => $this->token(),
            'submitUrl' => $game ? $this->urls->generate('api_game_update', ['id' => $game->id]) : $this->urls->generate('api_game_create'),
        ];
    }

    public function game(GameDto $game): array
    {
        return get_object_vars($game) + [
            'coverUrl' => $this->assets->getUrl($game->coverImage),
            'viewUrl' => $this->urls->generate('game_show', ['slug' => $game->slug]),
            'editUrl' => $this->urls->generate('panel_game_edit', ['id' => $game->id]),
            'deleteUrl' => $this->urls->generate('api_game_delete', ['id' => $game->id]),
        ];
    }

    private function types(): array
    {
        return $this->queries->ask(new ListDictionaryEntriesQuery());
    }

    private function token(): string
    {
        return $this->tokens->getToken('game_form')->getValue();
    }
}

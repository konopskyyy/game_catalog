<?php

declare(strict_types=1);

namespace App\Catalog\Game\Presentation\Controller;

use App\Catalog\Game\Application\Common\GameDto;
use App\Catalog\Game\Application\SearchCatalog\SearchCatalogQuery;
use App\Catalog\Game\Domain\Entity\Game;
use App\Shared\Presentation\LayoutProps;
use Symfony\Component\Asset\Packages;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Builds the props of the catalog, detail and 404 React pages.
 */
final class UiProps
{
    public function __construct(
        private readonly UrlGeneratorInterface $urls,
        private readonly Packages $assets,
        private readonly LayoutProps $layoutProps,
    ) {
    }

    /**
     * @param array{
     *     games: list<Game>,
     *     total: int,
     *     page: int,
     *     pages: int,
     *     types: list<array{value: string, label: string, count: int}>
     * } $result
     *
     * @return array<string, mixed>
     */
    public function catalog(SearchCatalogQuery $query, array $result): array
    {
        $q = $query->q;
        $type = $query->type;
        $sort = $query->sort;
        $page = $result['page'];
        $pageCount = $result['pages'];

        $chips = array_map(
            fn (array $item): array => $item + ['url' => $this->catalogUrl($q, $item['value'], $sort)],
            $result['types'],
        );

        $pages = [];
        for ($number = 1; $number <= $pageCount; ++$number) {
            $pages[] = [
                'page' => $number,
                'url' => $this->catalogUrl($q, $type, $sort, $number),
                'current' => $number === $page,
            ];
        }

        return $this->layoutProps->build('Katalog gier indie — Poziom Jeden') + [
            'games' => array_map($this->card(...), $result['games']),
            'total' => $result['total'],
            'page' => $page,
            'pageCount' => $pageCount,
            'types' => $chips,
            'chipAllUrl' => $this->catalogUrl($q, '', $sort),
            'pages' => $pages,
            'prevUrl' => $page > 1 ? $this->catalogUrl($q, $type, $sort, $page - 1) : null,
            'nextUrl' => $page < $pageCount ? $this->catalogUrl($q, $type, $sort, $page + 1) : null,
            'filters' => ['q' => $q, 'type' => $type, 'sort' => $sort],
            'sorts' => SearchCatalogQuery::SORTS,
            'clearUrl' => '' !== $q || '' !== $type || 'featured' !== $sort ? $this->urls->generate('game_index') : null,
        ];
    }

    /**
     * @param array{game: Game, related: list<Game>} $details
     *
     * @return array<string, mixed>
     */
    public function details(array $details): array
    {
        $game = GameDto::fromGame($details['game']);
        $typeLinks = [];
        foreach ($game->types as $index => $value) {
            $typeLinks[] = [
                'value' => $value,
                'label' => $game->typeLabels[$index] ?? $value,
                'url' => $this->urls->generate('game_index', ['type' => $value]),
            ];
        }

        $breadcrumbs = [['label' => 'Katalog gier', 'url' => $this->urls->generate('game_index')]];
        foreach ($typeLinks as $link) {
            $breadcrumbs[] = ['label' => $link['label'], 'url' => $link['url']];
        }
        $breadcrumbs[] = ['label' => $game->title, 'url' => null];

        $paragraphs = array_values(array_filter(
            array_map(trim(...), explode("\n\n", $game->description)),
            static fn (string $paragraph): bool => '' !== $paragraph,
        ));

        $related = $details['related'];
        $relatedHeading = [] !== $related && [] !== $typeLinks
            ? 'Więcej z typu '.$typeLinks[0]['label']
            : null;

        return $this->layoutProps->build($game->title.' — Poziom Jeden') + [
            'game' => [
                'title' => $game->title,
                'slug' => $game->slug,
                'tagline' => $game->tagline,
                'developer' => $game->developer,
                'releaseDate' => $game->releaseDate,
                'releaseDateDisplay' => (new \DateTimeImmutable($game->releaseDate))->format('d.m.Y'),
                'coverUrl' => $this->assets->getUrl($game->coverImage),
                'featured' => $game->featured,
                'tags' => $game->tags,
                'typeLinks' => $typeLinks,
                'descriptionParagraphs' => $paragraphs,
                'storeUrl' => $game->storeUrl,
            ],
            'breadcrumbs' => $breadcrumbs,
            'relatedHeading' => $relatedHeading,
            'related' => array_map($this->related(...), $related),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function error404(): array
    {
        return $this->layoutProps->build('Poziom nie istnieje! — Poziom Jeden') + [
            'searchUrl' => $this->urls->generate('game_index'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function card(Game $entity): array
    {
        $game = GameDto::fromGame($entity);

        return [
            'title' => $game->title,
            'slug' => $game->slug,
            'tagline' => $game->tagline,
            'developer' => $game->developer,
            'types' => $game->types,
            'typeLabels' => $game->typeLabels,
            'releaseYear' => substr($game->releaseDate, 0, 4),
            'coverUrl' => $this->assets->getUrl($game->coverImage),
            'detailUrl' => $this->urls->generate('game_show', ['slug' => $game->slug]),
            'featured' => $game->featured,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function related(Game $entity): array
    {
        $game = GameDto::fromGame($entity);

        return [
            'title' => $game->title,
            'developer' => $game->developer,
            'releaseYear' => substr($game->releaseDate, 0, 4),
            'coverUrl' => $this->assets->getUrl($game->coverImage),
            'detailUrl' => $this->urls->generate('game_show', ['slug' => $game->slug]),
        ];
    }

    private function catalogUrl(string $q, string $type, string $sort, ?int $page = null): string
    {
        $params = [];
        if ('' !== $q) {
            $params['q'] = $q;
        }
        if ('' !== $type) {
            $params['type'] = $type;
        }
        $params['sort'] = $sort;
        if (null !== $page) {
            $params['page'] = $page;
        }

        return $this->urls->generate('game_index', $params);
    }
}

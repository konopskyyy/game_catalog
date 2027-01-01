<?php

declare(strict_types=1);

namespace App\Catalog\Game\Presentation\Controller;

use App\Auth\Domain\Entity\User;
use App\Catalog\Dictionary\Application\Common\TypeLabelResolver;
use App\Catalog\Game\Application\Common\GameDto;
use App\Catalog\Game\Application\GetGameRating\GameRatingDto;
use App\Catalog\Game\Application\ListGameComments\GameCommentDto;
use App\Catalog\Game\Application\SearchCatalog\SearchCatalogQuery;
use App\Catalog\Game\Domain\Entity\Game;
use App\Catalog\Game\Domain\Entity\GameReport;
use App\Shared\Presentation\LayoutProps;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Asset\Packages;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * Builds the props of the catalog, detail and 404 React pages.
 */
final class UiProps
{
    /** nginx serves this path from the object storage. */
    public const MEDIA_URL = '/media/';

    public function __construct(
        private readonly UrlGeneratorInterface $urls,
        private readonly Packages $assets,
        private readonly LayoutProps $layoutProps,
        private readonly Security $security,
        private readonly CsrfTokenManagerInterface $tokens,
        private readonly TypeLabelResolver $labels,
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
     * @param list<GameCommentDto>                   $comments
     *
     * @return array<string, mixed>
     */
    public function details(array $details, GameRatingDto $rating, array $comments): array
    {
        $game = GameDto::fromGame($details['game'], $this->labels);
        $layout = $this->layoutProps->build($game->title.' — Poziom Jeden');
        $user = $this->security->getUser();
        $userEntity = $user instanceof User ? $user : null;
        $userId = $userEntity?->getId()->toRfc4122();
        $isAdmin = $this->security->isGranted('ROLE_ADMIN');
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

        return $layout + [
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
            'media' => array_map(static fn (array $media): array => ['type' => $media['type'], 'url' => self::MEDIA_URL.$media['path']], $game->media),
            'breadcrumbs' => $breadcrumbs,
            'relatedHeading' => $relatedHeading,
            'related' => array_map($this->related(...), $related),
            'rating' => [
                'average' => $rating->average,
                'count' => $rating->count,
                'userRating' => $rating->userRating,
                'canRate' => null !== $userId,
                'loginUrl' => $layout['loginUrl'],
                'rateUrl' => $this->urls->generate('game_rate', ['slug' => $game->slug]),
                'csrfToken' => null !== $userId ? $this->tokens->getToken('game_rating')->getValue() : null,
            ],
            'comments' => [
                'items' => array_map(fn (GameCommentDto $comment): array => [
                    'id' => $comment->id,
                    'authorEmail' => $comment->authorEmail,
                    'content' => $comment->content,
                    'createdAt' => $comment->createdAt,
                    'createdAtDisplay' => $comment->createdAtDisplay,
                    'canDelete' => $isAdmin || (null !== $userId && $comment->authorId === $userId),
                    'deleteUrl' => $this->urls->generate('game_comment_delete', ['slug' => $game->slug, 'id' => $comment->id]),
                ], $comments),
                'canComment' => null !== $userId,
                'loginUrl' => $layout['loginUrl'],
                'addUrl' => $this->urls->generate('game_comment_create', ['slug' => $game->slug]),
                'csrfToken' => null !== $userId ? $this->tokens->getToken('game_comment')->getValue() : null,
            ],
            'report' => [
                'url' => $this->urls->generate('game_report', ['slug' => $game->slug]),
                'csrfToken' => $this->tokens->getToken('game_report')->getValue(),
                'reasons' => array_map(
                    static fn (string $value): array => ['value' => $value, 'label' => GameReport::REASONS[$value]],
                    GameReport::REASON_KEYS,
                ),
                'contactEmail' => $userEntity?->getEmail() ?? '',
                'isLoggedIn' => null !== $userEntity,
            ],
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
        $game = GameDto::fromGame($entity, $this->labels);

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
        $game = GameDto::fromGame($entity, $this->labels);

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

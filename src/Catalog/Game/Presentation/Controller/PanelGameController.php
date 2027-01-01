<?php

declare(strict_types=1);

namespace App\Catalog\Game\Presentation\Controller;

use App\Auth\Domain\Entity\User;
use App\Catalog\Game\Application\Common\GameDto;
use App\Catalog\Game\Application\CreateGame\CreateGameCommand;
use App\Catalog\Game\Application\DeleteGame\DeleteGameCommand;
use App\Catalog\Game\Application\GetGameById\GetGameByIdQuery;
use App\Catalog\Game\Application\ListPanelGames\ListPanelGamesQuery;
use App\Catalog\Game\Application\UpdateGame\UpdateGameCommand;
use App\Shared\Application\Port\CommandBusInterface;
use App\Shared\Application\Port\QueryBusInterface;
use App\Shared\Presentation\LayoutProps;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Uid\Uuid;

final class PanelGameController extends AbstractController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly QueryBusInterface $queries,
        private readonly PanelProps $props,
        private readonly LayoutProps $layout,
    ) {
    }

    #[Route('/panel', name: 'panel_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('app.html.twig', [
            'component' => 'Panel',
            'props' => $this->layout->build('Panel twórcy — Poziom Jeden') + $this->props->manager(
                $this->queries->ask(new ListPanelGamesQuery($this->user()->getId())),
                $this->isGranted('ROLE_ADMIN'),
            ),
        ]);
    }

    #[Route('/panel/gry/nowa', name: 'panel_game_new', methods: ['GET'])]
    public function new(): Response
    {
        return $this->render('app.html.twig', [
            'component' => 'GameForm',
            'props' => $this->layout->build('Nowa gra — Poziom Jeden') + $this->props->form() + [
                'heading' => 'Nowa gra',
                'backUrl' => $this->generateUrl('panel_index'),
            ],
        ]);
    }

    #[Route('/panel/gry/{id}/edycja', name: 'panel_game_edit', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    public function edit(Uuid $id): Response
    {
        $game = $this->find($id, 'edit');

        return $this->render('app.html.twig', [
            'component' => 'GameForm',
            'props' => $this->layout->build('Edycja: '.$game->title.' — Poziom Jeden') + $this->props->form($game) + [
                'heading' => 'Edycja: '.$game->title,
                'backUrl' => $this->generateUrl('panel_index'),
            ],
        ]);
    }

    #[Route('/panel/api/gry', name: 'api_game_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $ownerId = $this->isGranted('ROLE_ADMIN') ? null : $this->user()->getId();

        return $this->json(['games' => array_map($this->props->game(...), $this->queries->ask(new ListPanelGamesQuery($ownerId)))]);
    }

    #[Route('/panel/api/gry/{id}', name: 'api_game_show', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    public function show(Uuid $id): JsonResponse
    {
        return $this->json($this->props->game($this->find($id, 'view')));
    }

    #[Route('/panel/api/gry', name: 'api_game_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->checkToken($request);
        $fields = $this->fields($request);
        $id = $this->commands->dispatch(new CreateGameCommand($this->user()->getId(), ...$fields));

        return $this->json(['id' => $id, 'redirect' => $this->generateUrl('game_show', ['slug' => $fields['slug']])], 201);
    }

    #[Route('/panel/api/gry/{id}', name: 'api_game_update', requirements: ['id' => Requirement::UUID], methods: ['POST'])]
    public function update(Uuid $id, Request $request): JsonResponse
    {
        $this->find($id, 'edit');
        $this->checkToken($request);
        $fields = $this->fields($request);
        $this->commands->dispatch(new UpdateGameCommand($id, $this->user()->getId(), $this->isGranted('ROLE_ADMIN'), ...$fields));

        return $this->json(['id' => $id, 'redirect' => $this->generateUrl('game_show', ['slug' => $fields['slug']])]);
    }

    #[Route('/panel/api/gry/{id}/usun', name: 'api_game_delete', requirements: ['id' => Requirement::UUID], methods: ['POST', 'DELETE'])]
    public function delete(Uuid $id, Request $request): JsonResponse
    {
        $this->find($id, 'delete');
        $this->checkToken($request);
        $this->commands->dispatch(new DeleteGameCommand($id, $this->user()->getId(), $this->isGranted('ROLE_ADMIN')));

        return $this->json(['redirect' => $this->generateUrl('panel_index')]);
    }

    private function find(Uuid $id, string $attribute): GameDto
    {
        $game = $this->queries->ask(new GetGameByIdQuery($id)) ?? throw $this->createNotFoundException('Nie znaleziono gry.');
        $this->denyAccessUnlessGranted($attribute, $game);

        return $game;
    }

    private function checkToken(Request $request): void
    {
        if (!$this->isCsrfTokenValid('game_form', $request->getPayload()->get('_csrf_token'))) {
            throw $this->createAccessDeniedException('Nieprawidłowy token CSRF.');
        }
    }

    /**
     * @return array<string, mixed> the arguments of GameInput
     */
    private function fields(Request $request): array
    {
        $data = $request->getPayload();
        $text = static fn (string $name): string => trim($data->getString($name));
        $list = static fn (string $name): array => $data->has($name) ? $data->all($name) : [];

        return [
            'title' => $text('title'),
            'slug' => $text('slug'),
            'tagline' => $text('tagline'),
            'description' => $text('description'),
            'developer' => $text('developer'),
            'types' => $list('types'),
            'tags' => $list('tags'),
            'releaseDate' => $text('releaseDate'),
            'storeUrl' => $text('storeUrl') ?: null,
            'featured' => $data->getBoolean('featured'),
            'coverImage' => $request->files->get('coverImage'),
            'media' => array_values($request->files->all('media')),
            'removedMedia' => $list('removeMedia'),
        ];
    }

    private function user(): User
    {
        return $this->getUser();
    }
}

<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Game;
use App\Repository\GameRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class GameController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function home(): Response
    {
        return $this->redirectToRoute('game_index');
    }

    #[Route('/gry', name: 'game_index', methods: ['GET'])]
    public function index(Request $request, GameRepository $games): Response
    {
        $q = (string) $request->query->get('q', '');
        $genre = trim((string) $request->query->get('genre', ''));
        $sort = (string) $request->query->get('sort', 'featured');
        $page = max(1, $request->query->getInt('page', 1));

        if (!array_key_exists($sort, GameRepository::SORTS)) {
            $sort = 'featured';
        }

        $result = $games->searchCatalog($q, $genre, $sort, $page);
        $genres = $games->findGenresWithCounts();

        return $this->render('game/index.html.twig', [
            'games' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
            'genres' => $genres,
            'sorts' => GameRepository::SORTS,
            'filters' => [
                'q' => trim($q),
                'genre' => $genre,
                'sort' => $sort,
            ],
        ]);
    }

    #[Route('/gry/{slug}', name: 'game_show', requirements: ['slug' => '[a-z0-9-]+'], methods: ['GET'])]
    public function show(string $slug, GameRepository $games): Response
    {
        $game = $games->findOneBy(['slug' => $slug]);
        if (!$game instanceof Game) {
            throw $this->createNotFoundException(sprintf('Nie znaleziono gry o adresie "%s".', $slug));
        }

        return $this->render('game/show.html.twig', [
            'game' => $game,
            'related' => $games->findRelated($game),
        ]);
    }
}

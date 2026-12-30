<?php

declare(strict_types=1);

namespace App\Catalog\Game\Presentation\Controller;

use App\Catalog\Game\Application\GetGameDetails\GetGameDetailsQuery;
use App\Catalog\Game\Application\SearchCatalog\SearchCatalogQuery;
use App\Shared\Application\Port\QueryBusInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class GameController extends AbstractController
{
    public function __construct(private readonly QueryBusInterface $queries)
    {
    }

    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function home(): Response
    {
        return $this->redirectToRoute('game_index');
    }

    #[Route('/gry', name: 'game_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = new SearchCatalogQuery(
            (string) $request->query->get('q', ''),
            (string) $request->query->get('type', ''),
            (string) $request->query->get('sort', 'featured'),
            $request->query->getInt('page', 1),
        );

        return $this->render('game/index.html.twig', $this->queries->ask($query) + [
            'sorts' => SearchCatalogQuery::SORTS,
            'filters' => ['q' => $query->q, 'type' => $query->type, 'sort' => $query->sort],
        ]);
    }

    #[Route('/gry/{slug}', name: 'game_show', requirements: ['slug' => '[a-z0-9-]+'], methods: ['GET'])]
    public function show(string $slug): Response
    {
        $details = $this->queries->ask(new GetGameDetailsQuery($slug))
            ?? throw $this->createNotFoundException(sprintf('Nie znaleziono gry o adresie "%s".', $slug));

        return $this->render('game/show.html.twig', $details);
    }
}

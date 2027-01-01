<?php

declare(strict_types=1);

namespace App\Catalog\Game\Presentation\Controller;

use App\Auth\Domain\Entity\User;
use App\Catalog\Game\Application\GetGameDetails\GetGameDetailsQuery;
use App\Catalog\Game\Application\GetGameRating\GetGameRatingQuery;
use App\Catalog\Game\Application\ListGameComments\ListGameCommentsQuery;
use App\Catalog\Game\Application\SearchCatalog\SearchCatalogQuery;
use App\Shared\Application\Port\QueryBusInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class GameController extends AbstractController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly UiProps $ui,
    ) {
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

        return $this->render('app.html.twig', [
            'component' => 'Catalog',
            'props' => $this->ui->catalog($query, $this->queries->ask($query)),
        ]);
    }

    #[Route('/gry/{slug}', name: 'game_show', requirements: ['slug' => '[a-z0-9-]+'], methods: ['GET'])]
    public function show(string $slug): Response
    {
        $details = $this->queries->ask(new GetGameDetailsQuery($slug))
            ?? throw $this->createNotFoundException(sprintf('Nie znaleziono gry o adresie "%s".', $slug));
        $user = $this->getUser();
        $userId = $user instanceof User ? $user->getId() : null;

        return $this->render('app.html.twig', [
            'component' => 'GameDetails',
            'props' => $this->ui->details(
                $details,
                $this->queries->ask(new GetGameRatingQuery($slug, $userId)),
                $this->queries->ask(new ListGameCommentsQuery($slug)),
            ),
        ]);
    }
}

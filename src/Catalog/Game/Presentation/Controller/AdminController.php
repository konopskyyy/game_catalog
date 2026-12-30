<?php

declare(strict_types=1);

namespace App\Catalog\Game\Presentation\Controller;

use App\Catalog\Dictionary\Application\ListDictionaryEntries\ListDictionaryEntriesQuery;
use App\Catalog\Game\Application\ListPanelGames\ListPanelGamesQuery;
use App\Shared\Application\Port\QueryBusInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AdminController extends AbstractController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
    ) {
    }

    #[Route('/admin', name: 'admin_index', methods: ['GET'])]
    public function index(PanelProps $props): Response
    {
        return $this->render('admin/index.html.twig', [
            'props' => $props->manager($this->queries->ask(new ListPanelGamesQuery()), true),
            'entries' => $this->queries->ask(new ListDictionaryEntriesQuery()),
        ]);
    }
}

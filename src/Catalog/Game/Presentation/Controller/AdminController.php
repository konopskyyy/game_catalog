<?php

declare(strict_types=1);

namespace App\Catalog\Game\Presentation\Controller;

use App\Catalog\Dictionary\Application\ListDictionaryEntries\ListDictionaryEntriesQuery;
use App\Catalog\Game\Application\ListPanelGames\ListPanelGamesQuery;
use App\Shared\Application\Port\QueryBusInterface;
use App\Shared\Presentation\LayoutProps;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\Routing\Attribute\Route;

final class AdminController extends AbstractController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
    ) {
    }

    #[Route('/admin', name: 'admin_index', methods: ['GET'])]
    public function index(Request $request, PanelProps $props, LayoutProps $layout): Response
    {
        $session = $request->getSession();
        $flashes = $session instanceof FlashBagAwareSessionInterface ? $session->getFlashBag()->all() : [];

        return $this->render('app.html.twig', [
            'component' => 'Admin',
            'props' => $layout->build('Panel administratora — Poziom Jeden')
                + $props->manager($this->queries->ask(new ListPanelGamesQuery()), true)
                + $props->dictionary($this->queries->ask(new ListDictionaryEntriesQuery()))
                + ['flashes' => $flashes],
        ]);
    }
}

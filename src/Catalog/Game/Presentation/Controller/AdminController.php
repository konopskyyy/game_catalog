<?php

declare(strict_types=1);

namespace App\Catalog\Game\Presentation\Controller;

use App\Catalog\Dictionary\Application\ListDictionaryEntries\ListDictionaryEntriesQuery;
use App\Catalog\Game\Application\ListGameReports\ListGameReportsQuery;
use App\Catalog\Game\Application\ListPanelGames\ListPanelGamesQuery;
use App\Catalog\Game\Application\ResolveGameReport\ResolveGameReportCommand;
use App\Catalog\Game\Domain\Exception\ReportNotFound;
use App\Shared\Application\Port\AdminSettingsProviderInterface;
use App\Shared\Application\Port\CommandBusInterface;
use App\Shared\Application\Port\QueryBusInterface;
use App\Shared\Presentation\LayoutProps;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Uid\Uuid;

final class AdminController extends AbstractController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly CommandBusInterface $commands,
    ) {
    }

    #[Route('/admin', name: 'admin_index', methods: ['GET'])]
    public function index(Request $request, PanelProps $props, AdminSettingsProviderInterface $settings, LayoutProps $layout): Response
    {
        $session = $request->getSession();
        $flashes = $session instanceof FlashBagAwareSessionInterface ? $session->getFlashBag()->all() : [];

        return $this->render('app.html.twig', [
            'component' => 'Admin',
            'props' => $layout->build('Panel administratora — Poziom Jeden')
                + $props->manager($this->queries->ask(new ListPanelGamesQuery()), true)
                + $props->dictionary($this->queries->ask(new ListDictionaryEntriesQuery()))
                + $props->reports($this->queries->ask(new ListGameReportsQuery()))
                + $settings->adminProps()
                + ['flashes' => $flashes],
        ]);
    }

    #[Route('/admin/zgloszenia/{id}/obsluz', name: 'admin_report_resolve', requirements: ['id' => Requirement::UUID], methods: ['POST'])]
    #[IsCsrfTokenValid('game_report', tokenKey: '_csrf_token')]
    public function resolveReport(Uuid $id): Response
    {
        try {
            $this->commands->dispatch(new ResolveGameReportCommand($id, $this->isGranted('ROLE_ADMIN')));
            $this->addFlash('success', 'Oznaczono zgłoszenie jako obsłużone.');
        } catch (ReportNotFound) {
            $this->addFlash('error', 'Nie znaleziono zgłoszenia.');
        }

        return $this->redirectToRoute('admin_index');
    }
}

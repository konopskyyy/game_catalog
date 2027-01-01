<?php

declare(strict_types=1);

namespace App\Legal\Presentation\Controller;

use App\Legal\Application\GetLegalDocumentBySlug\GetLegalDocumentBySlugQuery;
use App\Shared\Application\Port\QueryBusInterface;
use App\Shared\Presentation\LayoutProps;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LegalController extends AbstractController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly LayoutProps $layout,
    ) {
    }

    #[Route('/dokumenty/{slug}', name: 'legal_document', requirements: ['slug' => '[a-z0-9-]+'], methods: ['GET'])]
    public function show(string $slug): Response
    {
        $document = $this->queries->ask(new GetLegalDocumentBySlugQuery($slug))
            ?? throw $this->createNotFoundException('Nie znaleziono dokumentu.');

        return $this->render('app.html.twig', [
            'component' => 'LegalDocument',
            'props' => $this->layout->build($document->title.' — Poziom Jeden') + [
                'document' => [
                    'slug' => $document->slug,
                    'title' => $document->title,
                    'paragraphs' => $document->paragraphs(),
                ],
            ],
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Catalog\Game\Presentation\Controller;

use App\Auth\Domain\Entity\User;
use App\Catalog\Game\Application\AddGameComment\AddGameCommentCommand;
use App\Catalog\Game\Application\DeleteGameComment\DeleteGameCommentCommand;
use App\Catalog\Game\Application\GetGameRating\GetGameRatingQuery;
use App\Catalog\Game\Application\RateGame\RateGameCommand;
use App\Catalog\Game\Application\ReportGame\ReportGameCommand;
use App\Shared\Application\Port\CommandBusInterface;
use App\Shared\Application\Port\QueryBusInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\RateLimit;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Uid\Uuid;

final class GameCommunityController extends AbstractController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly QueryBusInterface $queries,
    ) {
    }

    #[Route('/gry/{slug}/ocena', name: 'game_rate', requirements: ['slug' => '[a-z0-9-]+'], methods: ['POST'])]
    #[IsCsrfTokenValid('game_rating', tokenKey: '_csrf_token')]
    #[RateLimit('game_rating')]
    public function rate(string $slug, Request $request): JsonResponse
    {
        $user = $this->user();
        $this->commands->dispatch(new RateGameCommand($slug, $user->getId(), $request->getPayload()->getInt('value')));
        $rating = $this->queries->ask(new GetGameRatingQuery($slug, $user->getId()));

        return $this->json([
            'message' => 'Zapisano ocenę.',
            'rating' => [
                'average' => $rating->average,
                'count' => $rating->count,
                'userRating' => $rating->userRating,
            ],
        ]);
    }

    #[Route('/gry/{slug}/komentarze', name: 'game_comment_create', requirements: ['slug' => '[a-z0-9-]+'], methods: ['POST'])]
    #[IsCsrfTokenValid('game_comment', tokenKey: '_csrf_token')]
    #[RateLimit('game_comment')]
    public function addComment(string $slug, Request $request): JsonResponse
    {
        $user = $this->user();
        $this->commands->dispatch(new AddGameCommentCommand($slug, $user->getId(), $request->getPayload()->getString('content')));

        return $this->json(['message' => 'Dodano komentarz.']);
    }

    #[Route('/gry/{slug}/komentarze/{id}/usun', name: 'game_comment_delete', requirements: ['slug' => '[a-z0-9-]+', 'id' => Requirement::UUID], methods: ['POST'])]
    #[IsCsrfTokenValid('game_comment', tokenKey: '_csrf_token')]
    public function deleteComment(string $slug, Uuid $id, Request $request): JsonResponse
    {
        $user = $this->user();
        $this->commands->dispatch(new DeleteGameCommentCommand($slug, $id, $user->getId(), $this->isGranted('ROLE_ADMIN')));

        return $this->json(['message' => 'Usunięto komentarz.']);
    }

    #[Route('/gry/{slug}/zgloszenia', name: 'game_report', requirements: ['slug' => '[a-z0-9-]+'], methods: ['POST'])]
    #[IsCsrfTokenValid('game_report', tokenKey: '_csrf_token')]
    #[RateLimit('game_report')]
    public function report(string $slug, Request $request): JsonResponse
    {
        $data = $request->getPayload();
        if ('' !== trim($data->getString('website'))) {
            return $this->json(['message' => 'Dziękujemy. Zgłoszenie zostało wysłane do supportu.']);
        }

        $user = $this->getUser();
        $this->commands->dispatch(new ReportGameCommand(
            $slug,
            $user instanceof User ? $user->getId() : null,
            $data->getString('reason'),
            $data->getString('description'),
            $data->getString('contactEmail'),
        ));

        return $this->json(['message' => 'Dziękujemy. Zgłoszenie zostało wysłane do supportu.']);
    }

    private function user(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedException('Zaloguj się, aby kontynuować.');
        }

        return $user;
    }
}

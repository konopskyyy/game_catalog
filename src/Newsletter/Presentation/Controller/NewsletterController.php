<?php

declare(strict_types=1);

namespace App\Newsletter\Presentation\Controller;

use App\Newsletter\Application\Confirm\ConfirmCommand;
use App\Newsletter\Application\GetSubscription\GetSubscriptionQuery;
use App\Newsletter\Application\GetSubscription\SubscriptionDto;
use App\Newsletter\Application\RequestUnsubscribe\RequestUnsubscribeCommand;
use App\Newsletter\Application\Subscribe\SubscribeCommand;
use App\Newsletter\Application\Unsubscribe\UnsubscribeCommand;
use App\Newsletter\Domain\Exception\SubscriptionNotFound;
use App\Shared\Application\Port\CommandBusInterface;
use App\Shared\Application\Port\QueryBusInterface;
use App\Shared\Presentation\LayoutProps;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\RateLimit;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Validator\Exception\ValidationFailedException;

final class NewsletterController extends AbstractController
{
    private const TOKEN = '[a-f0-9]{64}';

    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly QueryBusInterface $queries,
        private readonly LayoutProps $layout,
        private readonly CsrfTokenManagerInterface $tokens,
    ) {
    }

    #[Route('/newsletter', name: 'newsletter_subscribe', methods: ['POST'])]
    #[IsCsrfTokenValid('newsletter', tokenKey: '_csrf_token')]
    #[RateLimit('newsletter')]
    public function subscribe(Request $request): JsonResponse
    {
        return $this->accept(
            new SubscribeCommand($request->getPayload()->getString('email')),
            'Sprawdź skrzynkę. Wysłaliśmy wiadomość z dalszymi krokami.',
        );
    }

    #[Route('/newsletter/wypisz', name: 'newsletter_unsubscribe_request', methods: ['POST'])]
    #[IsCsrfTokenValid('newsletter', tokenKey: '_csrf_token')]
    #[RateLimit('newsletter')]
    public function requestUnsubscribe(Request $request): JsonResponse
    {
        return $this->accept(
            new RequestUnsubscribeCommand($request->getPayload()->getString('email')),
            'Jeśli ten adres jest na liście, wysłaliśmy na niego odnośnik do wypisu.',
        );
    }

    #[Route('/newsletter/potwierdz/{token}', name: 'newsletter_confirm', requirements: ['token' => self::TOKEN], methods: ['GET'])]
    public function confirmPage(string $token): Response
    {
        $subscription = $this->find($token);

        return $this->page('Potwierdź zapis', sprintf('Potwierdź, że chcesz dostawać newsletter na adres %s.', $subscription->email), [
            'buttonLabel' => 'Potwierdzam zapis',
            'actionUrl' => $this->generateUrl('newsletter_confirm', ['token' => $token]),
        ]);
    }

    #[Route('/newsletter/potwierdz/{token}', requirements: ['token' => self::TOKEN], methods: ['POST'])]
    #[IsCsrfTokenValid('newsletter', tokenKey: '_csrf_token')]
    public function confirm(string $token): Response
    {
        $this->run(new ConfirmCommand($token));

        return $this->page('Zapis potwierdzony', 'Dziękujemy. Od teraz dostajesz newsletter Poziom Jeden.');
    }

    #[Route('/newsletter/wypisz/{token}', name: 'newsletter_unsubscribe', requirements: ['token' => self::TOKEN], methods: ['GET'])]
    public function unsubscribePage(string $token): Response
    {
        $subscription = $this->find($token);

        return $this->page('Wypis z newslettera', sprintf('Czy wypisać adres %s?', $subscription->email), [
            'buttonLabel' => 'Wypisz mnie',
            'actionUrl' => $this->generateUrl('newsletter_unsubscribe', ['token' => $token]),
        ]);
    }

    #[Route('/newsletter/wypisz/{token}', requirements: ['token' => self::TOKEN], methods: ['POST'])]
    #[IsCsrfTokenValid('newsletter', tokenKey: '_csrf_token')]
    public function unsubscribe(string $token): Response
    {
        $this->run(new UnsubscribeCommand($token));

        return $this->page('Adres wypisany', 'Usunęliśmy Twój adres z listy newslettera.');
    }

    private function accept(object $command, string $message): JsonResponse
    {
        try {
            $this->commands->dispatch($command);
        } catch (ValidationFailedException $e) {
            return $this->json(['message' => (string) $e->getViolations()->get(0)->getMessage()], 422);
        }

        return $this->json(['message' => $message]);
    }

    private function run(object $command): void
    {
        try {
            $this->commands->dispatch($command);
        } catch (SubscriptionNotFound $e) {
            throw $this->createNotFoundException($e->getMessage(), $e);
        }
    }

    private function find(string $token): SubscriptionDto
    {
        return $this->queries->ask(new GetSubscriptionQuery($token))
            ?? throw $this->createNotFoundException('Nie znaleziono zapisu na newsletter.');
    }

    /**
     * @param array{buttonLabel?: string, actionUrl?: string} $action
     */
    private function page(string $heading, string $message, array $action = []): Response
    {
        return $this->render('app.html.twig', [
            'component' => 'NewsletterPage',
            'props' => $this->layout->build($heading.' — Poziom Jeden') + $action + [
                'heading' => $heading,
                'message' => $message,
                'csrfToken' => $this->tokens->getToken('newsletter')->getValue(),
            ],
        ]);
    }
}

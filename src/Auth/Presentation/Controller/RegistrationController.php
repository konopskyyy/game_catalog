<?php

declare(strict_types=1);

namespace App\Auth\Presentation\Controller;

use App\Auth\Application\ActivateAccount\ActivateAccountCommand;
use App\Auth\Application\GetActivation\GetActivationQuery;
use App\Auth\Application\Register\RegisterCommand;
use App\Auth\Domain\Exception\ActivationTokenNotFound;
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

final class RegistrationController extends AbstractController
{
    private const TOKEN = '[a-f0-9]{64}';

    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly QueryBusInterface $queries,
        private readonly LayoutProps $layout,
        private readonly CsrfTokenManagerInterface $tokens,
    ) {
    }

    #[Route('/rejestracja', name: 'app_register', methods: ['GET'])]
    public function register(): Response
    {
        return $this->render('app.html.twig', [
            'component' => 'Register',
            'props' => $this->layout->build('Rejestracja — Poziom Jeden') + [
                'registerUrl' => $this->generateUrl('app_register_submit'),
                'csrfToken' => $this->tokens->getToken('register')->getValue(),
                'regulationsUrl' => $this->generateUrl('legal_document', ['slug' => 'regulamin']),
            ],
        ]);
    }

    #[Route('/rejestracja', name: 'app_register_submit', methods: ['POST'])]
    #[IsCsrfTokenValid('register', tokenKey: '_csrf_token')]
    #[RateLimit('registration')]
    public function submit(Request $request): JsonResponse
    {
        try {
            $payload = $request->getPayload();
            $this->commands->dispatch(new RegisterCommand($payload->getString('email'), $payload->getString('password'), $payload->getBoolean('termsAccepted')));
        } catch (ValidationFailedException $e) {
            return $this->json(['message' => (string) $e->getViolations()->get(0)->getMessage()], 422);
        }

        return $this->json(['message' => 'Sprawdź skrzynkę. Wysłaliśmy wiadomość z odnośnikiem aktywacyjnym.']);
    }

    #[Route('/rejestracja/aktywacja/{token}', name: 'app_register_activate', requirements: ['token' => self::TOKEN], methods: ['GET'])]
    public function activationPage(string $token): Response
    {
        $activation = $this->queries->ask(new GetActivationQuery($token))
            ?? throw $this->createNotFoundException('Nie znaleziono konta do aktywacji.');

        return $this->activationPageResponse(
            'Aktywuj konto',
            sprintf('Potwierdź aktywację konta dla adresu %s.', $activation->email),
            [
                'buttonLabel' => 'Aktywuj konto',
                'actionUrl' => $this->generateUrl('app_register_activate_submit', ['token' => $token]),
            ],
        );
    }

    #[Route('/rejestracja/aktywacja/{token}', name: 'app_register_activate_submit', requirements: ['token' => self::TOKEN], methods: ['POST'])]
    #[IsCsrfTokenValid('activate', tokenKey: '_csrf_token')]
    public function activate(string $token): Response
    {
        try {
            $this->commands->dispatch(new ActivateAccountCommand($token));
        } catch (ActivationTokenNotFound $e) {
            throw $this->createNotFoundException($e->getMessage(), $e);
        }

        return $this->activationPageResponse('Konto aktywne', 'Możesz się już zalogować i korzystać z panelu twórcy.');
    }

    /**
     * @param array{buttonLabel?: string, actionUrl?: string} $action
     */
    private function activationPageResponse(string $heading, string $message, array $action = []): Response
    {
        return $this->render('app.html.twig', [
            'component' => 'ActivationPage',
            'props' => $this->layout->build($heading.' — Poziom Jeden') + $action + [
                'heading' => $heading,
                'message' => $message,
                'csrfToken' => $this->tokens->getToken('activate')->getValue(),
            ],
        ]);
    }
}

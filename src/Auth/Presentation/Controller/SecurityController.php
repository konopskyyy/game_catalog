<?php

declare(strict_types=1);

namespace App\Auth\Presentation\Controller;

use App\Shared\Presentation\LayoutProps;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class SecurityController extends AbstractController
{
    public function __construct(
        private readonly LayoutProps $layout,
        private readonly CsrfTokenManagerInterface $tokens,
    ) {
    }

    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authentication): Response
    {
        $error = $authentication->getLastAuthenticationError();
        $message = $error instanceof CustomUserMessageAccountStatusException
            ? $error->getMessageKey()
            : 'Nieprawidłowy e-mail lub hasło.';

        return $this->render('app.html.twig', [
            'component' => 'Login',
            'props' => $this->layout->build('Logowanie — Poziom Jeden') + [
                'loginUrl' => $this->generateUrl('app_login'),
                'csrfToken' => $this->tokens->getToken('authenticate')->getValue(),
                'lastUsername' => $authentication->getLastUsername(),
                'error' => $error ? $message : null,
            ],
        ]);
    }

    #[Route('/logout', name: 'app_logout', methods: ['POST'])]
    public function logout(): never
    {
        throw new \LogicException('The logout firewall intercepts this route.');
    }
}

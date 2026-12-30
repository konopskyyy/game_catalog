<?php

declare(strict_types=1);

namespace App\Auth\Infrastructure\Security;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

/**
 * API clients get a 401, browsers get the login page.
 */
final class EntryPoint implements AuthenticationEntryPointInterface
{
    public function __construct(private readonly UrlGeneratorInterface $urls)
    {
    }

    #[\Override]
    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        if (str_starts_with($request->getPathInfo(), '/panel/api') || \in_array('application/json', $request->getAcceptableContentTypes(), true)) {
            return new JsonResponse(['message' => 'Zaloguj się, aby kontynuować.'], Response::HTTP_UNAUTHORIZED);
        }

        return new RedirectResponse($this->urls->generate('app_login'));
    }
}

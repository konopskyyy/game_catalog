<?php

declare(strict_types=1);

namespace App\Catalog\Game\Presentation\EventListener;

use App\Catalog\Game\Domain\Exception\AccessDenied;
use App\Catalog\Game\Domain\Exception\CommentNotFound;
use App\Catalog\Game\Domain\Exception\GameNotFound;
use App\Catalog\Game\Domain\Exception\ReportNotFound;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * Turns the exceptions of /panel/api into JSON responses.
 */
// Before the firewall's listener (priority 1), which would otherwise handle an access denial.
#[AsEventListener(priority: 2)]
final class ApiExceptionListener
{
    public function __construct(private readonly Security $security)
    {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        $path = $request->getPathInfo();
        $isCommunityEndpoint = preg_match('#^/gry/[a-z0-9-]+/(?:ocena|komentarze|zgloszenia)(?:/|$)#', $path) && $request->isMethod('POST');
        if (!str_starts_with($path, '/panel/api') && !$isCommunityEndpoint) {
            return;
        }

        $e = $event->getThrowable();
        if ($e instanceof ValidationFailedException) {
            $errors = [];
            foreach ($e->getViolations() as $violation) {
                // "types[0]" belongs to the "types" field
                $errors[strtok($violation->getPropertyPath(), '[')][] = (string) $violation->getMessage();
            }
            $event->setResponse(new JsonResponse(['message' => 'Popraw błędy w formularzu.', 'errors' => $errors], 422));

            return;
        }

        [$status, $message] = match (true) {
            $e instanceof GameNotFound, $e instanceof CommentNotFound, $e instanceof ReportNotFound => [404, $e->getMessage()],
            $e instanceof AccessDenied => [403, $e->getMessage()],
            // anonymous users are left to the entry point
            $e instanceof AccessDeniedException && null !== $this->security->getUser() => [403, 'Brak uprawnień.'],
            $e instanceof HttpExceptionInterface => [$e->getStatusCode(), 404 === $e->getStatusCode() ? 'Nie znaleziono.' : 'Nie można wykonać żądania.'],
            default => [null, null],
        };

        if ($status) {
            $event->setResponse(new JsonResponse(['message' => $message], $status));
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Presentation\Controller;

use App\Catalog\Dictionary\Application\CreateDictionaryEntry\CreateDictionaryEntryCommand;
use App\Catalog\Dictionary\Application\DeleteDictionaryEntry\DeleteDictionaryEntryCommand;
use App\Catalog\Dictionary\Domain\Entity\DictionaryEntry;
use App\Catalog\Dictionary\Domain\Exception\DictionaryEntryNotFound;
use App\Catalog\Dictionary\Domain\Exception\DictionaryValueInUse;
use App\Shared\Application\Port\CommandBusInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Exception\ValidationFailedException;

final class DictionaryController extends AbstractController
{
    public function __construct(private readonly CommandBusInterface $commands)
    {
    }

    #[Route('/admin/slownik', name: 'admin_dictionary_add', methods: ['POST'])]
    #[IsCsrfTokenValid('dictionary', tokenKey: '_csrf_token')]
    public function add(Request $request): Response
    {
        try {
            $this->commands->dispatch(new CreateDictionaryEntryCommand(DictionaryEntry::KEY_TYPE, trim($request->getPayload()->getString('value')), trim($request->getPayload()->getString('label')) ?: null));
            $this->addFlash('success', 'Dodano wartość do słownika.');
        } catch (ValidationFailedException $e) {
            foreach ($e->getViolations() as $violation) {
                $this->addFlash('error', (string) $violation->getMessage());
            }
        }

        return $this->redirectToRoute('admin_index');
    }

    #[Route('/admin/slownik/{id}/usun', name: 'admin_dictionary_delete', requirements: ['id' => Requirement::UUID], methods: ['POST'])]
    #[IsCsrfTokenValid('dictionary', tokenKey: '_csrf_token')]
    public function delete(Uuid $id): Response
    {
        try {
            $this->commands->dispatch(new DeleteDictionaryEntryCommand($id));
            $this->addFlash('success', 'Usunięto wartość ze słownika.');
        } catch (DictionaryValueInUse $e) {
            $this->addFlash('error', $e->getMessage());
        } catch (DictionaryEntryNotFound $e) {
            throw $this->createNotFoundException($e->getMessage(), $e);
        }

        return $this->redirectToRoute('admin_index');
    }
}

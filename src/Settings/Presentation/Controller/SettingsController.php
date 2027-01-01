<?php

declare(strict_types=1);

namespace App\Settings\Presentation\Controller;

use App\Settings\Application\UpdateSettings\UpdateSettingsCommand;
use App\Shared\Application\Port\CommandBusInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Validator\Exception\ValidationFailedException;

final class SettingsController extends AbstractController
{
    public function __construct(private readonly CommandBusInterface $commands)
    {
    }

    #[Route('/admin/ustawienia', name: 'admin_settings_update', methods: ['POST'])]
    #[IsCsrfTokenValid('settings', tokenKey: '_csrf_token')]
    public function update(Request $request): Response
    {
        $data = $request->getPayload();
        $text = static fn (string $name): string => $data->getString($name);

        try {
            $this->commands->dispatch(new UpdateSettingsCommand(
                $text('ga4Id'),
                $text('gtmId'),
                $text('metaPixelId'),
                $text('hotjarId'),
                $text('clarityId'),
                $text('googleSiteVerification'),
                $text('patroniteUrl'),
            ));
            $this->addFlash('success', 'Zapisano ustawienia analityki i integracji.');
        } catch (ValidationFailedException $e) {
            foreach ($e->getViolations() as $violation) {
                $this->addFlash('error', (string) $violation->getMessage());
            }
        }

        return $this->redirectToRoute('admin_index');
    }
}

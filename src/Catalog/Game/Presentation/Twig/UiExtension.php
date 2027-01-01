<?php

declare(strict_types=1);

namespace App\Catalog\Game\Presentation\Twig;

use App\Catalog\Game\Presentation\Controller\UiProps;
use Twig\Attribute\AsTwigFunction;

/**
 * Exposes the 404 props to the error template, which has no controller.
 */
final class UiExtension
{
    public function __construct(private readonly UiProps $props)
    {
    }

    /**
     * @return array<string, mixed>
     */
    #[AsTwigFunction('error404_props')]
    public function error404Props(): array
    {
        return $this->props->error404();
    }
}

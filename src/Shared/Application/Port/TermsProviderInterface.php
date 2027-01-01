<?php

declare(strict_types=1);

namespace App\Shared\Application\Port;

interface TermsProviderInterface
{
    /**
     * @return TermsDto|null the published document as visitors see it now
     */
    public function current(string $slug): ?TermsDto;
}

<?php

declare(strict_types=1);

namespace App\Shared\Application\Port;

interface AdminSettingsProviderInterface
{
    /**
     * @return array<string, mixed>
     */
    public function adminProps(): array;
}

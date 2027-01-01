<?php

declare(strict_types=1);

namespace App\Shared\Application\Port;

final readonly class TermsDto
{
    public function __construct(
        public string $slug,
        public string $title,
        public string $content,
    ) {
    }
}

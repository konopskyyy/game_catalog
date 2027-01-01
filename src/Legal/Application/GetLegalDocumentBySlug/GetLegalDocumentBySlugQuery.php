<?php

declare(strict_types=1);

namespace App\Legal\Application\GetLegalDocumentBySlug;

final class GetLegalDocumentBySlugQuery
{
    public function __construct(public readonly string $slug)
    {
    }
}

<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Presentation\Twig;

use App\Catalog\Dictionary\Application\TypeLabels\TypeLabels;
use Twig\Attribute\AsTwigFilter;

final class TypeLabelExtension
{
    #[AsTwigFilter('type_label')]
    public function label(string $value): string
    {
        return TypeLabels::label($value);
    }
}

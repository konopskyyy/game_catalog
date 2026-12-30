<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Domain\Validation;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class DictionaryTypes extends Constraint
{
    public string $message = 'Typ "{{ value }}" nie istnieje w słowniku.';
}

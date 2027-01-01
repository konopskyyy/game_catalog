<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Application\CreateDictionaryEntry;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateDictionaryEntryCommand
{
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 50)]
        public readonly string $key,
        #[Assert\NotBlank(message: 'Podaj wartość.'), Assert\Length(max: 60)]
        #[Assert\Regex(pattern: '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', message: 'Wartość może zawierać tylko małe litery, cyfry i myślniki.')]
        public readonly string $value,
        #[Assert\Length(max: 60, maxMessage: 'Nazwa może mieć najwyżej 60 znaków.')]
        public readonly ?string $label = null,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Domain\Validation;

use App\Catalog\Dictionary\Domain\Entity\DictionaryEntry;
use App\Catalog\Dictionary\Domain\Repository\DictionaryEntryRepositoryInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class DictionaryTypesValidator extends ConstraintValidator
{
    public function __construct(private readonly DictionaryEntryRepositoryInterface $dictionary)
    {
    }

    #[\Override]
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof DictionaryTypes) {
            throw new UnexpectedTypeException($constraint, DictionaryTypes::class);
        }

        if (!\is_array($value) || [] === $value) {
            return;
        }

        $allowed = $this->dictionary->findValues(DictionaryEntry::KEY_TYPE);
        foreach ($value as $type) {
            if (\is_string($type) && !\in_array($type, $allowed, true)) {
                $this->context->buildViolation($constraint->message)->setParameter('{{ value }}', $type)->addViolation();
            }
        }
    }
}

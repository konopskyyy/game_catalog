<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Application\Common;

use App\Catalog\Dictionary\Domain\Entity\DictionaryEntry;
use App\Catalog\Dictionary\Domain\Repository\DictionaryEntryRepositoryInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * The names of the game types, as the admin typed them in the dictionary.
 */
final class TypeLabelResolver implements ResetInterface
{
    /** @var array<string, string>|null */
    private ?array $labels = null;

    public function __construct(private readonly DictionaryEntryRepositoryInterface $dictionary)
    {
    }

    public function label(string $value): string
    {
        if (null === $this->labels) {
            $this->labels = [];
            foreach ($this->dictionary->findByKey(DictionaryEntry::KEY_TYPE) as $entry) {
                $this->labels[$entry->getValue()] = $entry->getLabel();
            }
        }

        return $this->labels[$value] ?? mb_ucfirst($value);
    }

    #[\Override]
    public function reset(): void
    {
        $this->labels = null;
    }
}

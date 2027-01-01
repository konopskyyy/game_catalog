<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Domain\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'dictionary_entries')]
#[ORM\UniqueConstraint(name: 'uniq_dictionary_key_value', columns: ['key', 'value'])]
#[UniqueEntity(fields: ['key', 'value'], errorPath: 'value', message: 'Ta wartość już istnieje w słowniku.')]
class DictionaryEntry
{
    public const KEY_TYPE = 'type';

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $id;

    public function __construct(
        #[ORM\Column(length: 50)]
        #[Assert\NotBlank]
        #[Assert\Length(max: 50)]
        private string $key,
        #[ORM\Column(length: 60)]
        #[Assert\NotBlank]
        #[Assert\Length(max: 60)]
        #[Assert\Regex(pattern: '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', message: 'Wartość może zawierać tylko małe litery, cyfry i myślniki.')]
        private string $value,
        #[ORM\Column(length: 60, nullable: true)]
        #[Assert\Length(max: 60)]
        private ?string $label = null,
    ) {
        $this->id = Uuid::v7();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function getLabel(): string
    {
        return $this->label ?? mb_ucfirst($this->value);
    }
}

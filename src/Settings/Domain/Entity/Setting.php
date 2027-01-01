<?php

declare(strict_types=1);

namespace App\Settings\Domain\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'settings')]
class Setting
{
    public const GA4_ID = 'analytics.ga4_id';
    public const GTM_ID = 'analytics.gtm_id';
    public const META_PIXEL_ID = 'analytics.meta_pixel_id';
    public const HOTJAR_ID = 'analytics.hotjar_id';
    public const CLARITY_ID = 'analytics.clarity_id';
    public const GOOGLE_SITE_VERIFICATION = 'integrations.google_site_verification';
    public const PATRONITE_URL = 'support.patronite_url';

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $id;

    public function __construct(
        #[ORM\Column(length: 100, unique: true)]
        #[Assert\NotBlank]
        #[Assert\Length(max: 100)]
        private string $key,
        #[ORM\Column(type: 'text')]
        #[Assert\Length(max: 5000)]
        private string $value,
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

    public function setValue(string $value): static
    {
        $this->value = $value;

        return $this;
    }
}

<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\Common;

use App\Catalog\Dictionary\Domain\Validation\DictionaryTypes;
use Symfony\Component\Validator\Constraints as Assert;

abstract class GameInput
{
    /**
     * @param list<string>       $types
     * @param list<string>       $tags
     * @param list<\SplFileInfo> $media
     */
    public function __construct(
        #[Assert\NotBlank(message: 'Podaj tytuł.'), Assert\Length(max: 180)]
        public readonly string $title,
        #[Assert\NotBlank(message: 'Podaj slug.'), Assert\Length(max: 200)]
        #[Assert\Regex(pattern: '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', message: 'Slug może zawierać tylko małe litery, cyfry i myślniki.')]
        public readonly string $slug,
        #[Assert\NotBlank(message: 'Podaj zajawkę.'), Assert\Length(max: 255)]
        public readonly string $tagline,
        #[Assert\NotBlank(message: 'Podaj opis.')]
        public readonly string $description,
        #[Assert\NotBlank(message: 'Podaj twórcę.'), Assert\Length(max: 150)]
        public readonly string $developer,
        #[Assert\Count(min: 1, minMessage: 'Wybierz co najmniej jeden typ.')]
        #[Assert\All([new Assert\Type('string')])]
        #[DictionaryTypes]
        public readonly array $types,
        #[Assert\All([new Assert\Type('string'), new Assert\Length(max: 60)])]
        public readonly array $tags,
        #[Assert\NotBlank(message: 'Podaj datę premiery.'), Assert\Date(message: 'Podaj datę w formacie RRRR-MM-DD.')]
        public readonly string $releaseDate,
        // Rendered as a link, so only web addresses are accepted.
        #[Assert\Url(message: 'Podaj poprawny adres http lub https.'), Assert\Length(max: 255)]
        public readonly ?string $storeUrl = null,
        public readonly bool $featured = false,
        #[Assert\File(
            maxSize: '2M',
            extensions: ['png', 'jpg', 'jpeg', 'webp', 'svg'],
            maxSizeMessage: 'Okładka może mieć najwyżej 2 MB.',
            extensionsMessage: 'Okładka musi być plikiem PNG, JPEG, WebP lub SVG.',
        )]
        public readonly ?\SplFileInfo $coverImage = null,
        #[Assert\All([new Assert\File(
            maxSize: '15M',
            mimeTypes: ['image/png', 'image/jpeg', 'image/webp', 'video/mp4', 'video/webm'],
            maxSizeMessage: 'Screen lub wideo może mieć najwyżej 15 MB.',
            mimeTypesMessage: 'Dozwolone są pliki PNG, JPEG, WebP, MP4 i WebM.',
        )])]
        public readonly array $media = [],
        /** @var list<string> identifiers of the media to delete */
        #[Assert\All([new Assert\Uuid()])]
        public readonly array $removedMedia = [],
    ) {
    }
}

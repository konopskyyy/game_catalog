<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\AddGameComment;

use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

final class AddGameCommentCommand
{
    #[Assert\NotBlank(message: 'Treść komentarza nie może być pusta.')]
    #[Assert\Length(max: 1000, maxMessage: 'Komentarz może mieć najwyżej 1000 znaków.')]
    public readonly string $content;

    public function __construct(
        public readonly string $slug,
        public readonly Uuid $authorId,
        string $content,
    ) {
        $this->content = trim($content);
    }
}

<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\Common;

use App\Catalog\Game\Domain\Repository\GameRepositoryInterface;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;

/**
 * The rules of a saved game that need the database.
 */
final class GameRules
{
    public const MAX_MEDIA = 8;

    public function __construct(private readonly GameRepositoryInterface $games)
    {
    }

    public function check(GameInput $input, ?Uuid $id): ConstraintViolationList
    {
        $violations = new ConstraintViolationList();
        if ($this->games->slugExists($input->slug, $id ?? Uuid::v7())) {
            $violations->add(new ConstraintViolation('Gra o tym adresie URL (slug) już istnieje.', null, [], $input, 'slug', $input->slug));
        }

        $kept = 0;
        foreach ($id ? $this->games->findById($id)?->getMedia() ?? [] : [] as $media) {
            $kept += \in_array($media->getId()->toRfc4122(), $input->removedMedia, true) ? 0 : 1;
        }
        if ($kept + \count($input->media) > self::MAX_MEDIA) {
            $violations->add(new ConstraintViolation(\sprintf('Gra może mieć najwyżej %d screenów i filmów.', self::MAX_MEDIA), null, [], $input, 'media', null));
        }

        return $violations;
    }
}

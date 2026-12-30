<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\Common;

use App\Catalog\Game\Application\Port\CoverStorageInterface;
use App\Catalog\Game\Domain\Entity\Game;
use App\Catalog\Game\Domain\Repository\GameRepositoryInterface;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * The part that creating and updating a game have in common.
 */
final class GameWriter
{
    public function __construct(
        private readonly GameRepositoryInterface $games,
        private readonly CoverStorageInterface $covers,
    ) {
    }

    public function write(Game $game, GameInput $input): void
    {
        if ($this->games->slugExists($input->slug, $game->getId())) {
            $message = 'Gra o tym adresie URL (slug) już istnieje.';

            throw new ValidationFailedException($input, new ConstraintViolationList([new ConstraintViolation($message, null, [], $input, 'slug', $input->slug)]));
        }

        $game->setTitle($input->title)
            ->setSlug($input->slug)
            ->setTagline($input->tagline)
            ->setDescription($input->description)
            ->setDeveloper($input->developer)
            ->setTypes($input->types)
            ->setTags($input->tags)
            ->setReleaseDate(new \DateTimeImmutable($input->releaseDate))
            ->setStoreUrl($input->storeUrl ?: null)
            ->setFeatured($input->featured);

        $previous = $game->getCoverImage();
        $uploaded = $input->coverImage ? $this->covers->store($input->coverImage, $input->slug) : null;
        $game->setCoverImage($uploaded ?? ($previous ?: 'images/covers/default.svg'));

        try {
            $this->games->save($game);
        } catch (\Throwable $e) {
            if ($uploaded) {
                $this->covers->delete($uploaded);
            }

            throw $e;
        }

        if ($uploaded) {
            $this->covers->delete($previous);
        }
    }
}

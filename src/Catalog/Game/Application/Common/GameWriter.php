<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\Common;

use App\Catalog\Game\Application\Port\CoverStorageInterface;
use App\Catalog\Game\Application\Port\MediaStorageInterface;
use App\Catalog\Game\Domain\Entity\Game;
use App\Catalog\Game\Domain\Entity\GameMedia;
use App\Catalog\Game\Domain\Repository\GameRepositoryInterface;

/**
 * The part that creating and updating a game have in common.
 */
final class GameWriter
{
    public function __construct(
        private readonly GameRepositoryInterface $games,
        private readonly CoverStorageInterface $covers,
        private readonly MediaStorageInterface $mediaStorage,
    ) {
    }

    public function write(Game $game, GameInput $input): void
    {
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

        $removed = [];
        foreach ($game->getMedia() as $media) {
            if (\in_array($media->getId()->toRfc4122(), $input->removedMedia, true)) {
                $game->removeMedia($media);
                $removed[] = $media->getPath();
            }
        }

        $stored = [];
        try {
            foreach ($input->media as $file) {
                $path = $this->mediaStorage->store($file, $game->getId()->toRfc4122());
                $stored[] = $path;
                $game->addMedia($path, preg_match('/\.(mp4|webm)$/', $path) ? GameMedia::VIDEO : GameMedia::IMAGE);
            }
            $this->games->save($game);
        } catch (\Throwable $e) {
            if ($uploaded) {
                $this->covers->delete($uploaded);
            }
            array_map($this->mediaStorage->delete(...), $stored);

            throw $e;
        }

        if ($uploaded) {
            $this->covers->delete($previous);
        }
        array_map($this->mediaStorage->delete(...), $removed);
    }
}

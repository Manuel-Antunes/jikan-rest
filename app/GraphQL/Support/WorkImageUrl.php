<?php

namespace App\GraphQL\Support;

/** `Anime.imageUrl` and `Manga.imageUrl`. */
abstract class WorkImageUrl
{
    public function __invoke(mixed $root): ?string
    {
        return data_get($root, 'images.jpg.large_image_url') ?? data_get($root, 'images.jpg.image_url');
    }
}

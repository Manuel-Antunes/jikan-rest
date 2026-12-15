<?php

namespace App\GraphQL\Types\AnimeVideos;

use App\GraphQL\Support\WorkPagedPart;
use App\Models\Anime;
use App\Models\Manga;

/** `AnimeVideos.episodes`: documents `anime:{id}:videos:episodes:{page}`, which REST's /videos/episodes route reads too. */
final class Episodes extends WorkPagedPart
{
    protected function part(): string
    {
        return 'videos_episodes';
    }

    protected function work(mixed $root): Anime
    {
        return $root['anime'];
    }

    protected function node(array $item, Anime|Manga $work): array
    {
        return [
            'number' => (int) $item['mal_id'],
            'title' => $item['title'] ?? null,
            'label' => $item['episode'] ?? null,
            'url' => $item['url'],
            'images' => $item['images'] ?? null,
        ];
    }
}

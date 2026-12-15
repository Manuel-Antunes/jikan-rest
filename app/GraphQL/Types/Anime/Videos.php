<?php

namespace App\GraphQL\Types\Anime;

use App\GraphQL\Support\WorkPart;
use App\Models\Anime;
use App\Models\CachedDocument;
use App\Models\Manga;

/** `videos`: document `anime:{id}:videos` (promos and music videos); the episodes are paged apart (AnimeVideos.episodes). */
final class Videos extends WorkPart
{
    protected function part(): string
    {
        return 'videos';
    }

    protected function shape(CachedDocument $document, Anime|Manga $work, array $args): array
    {
        return [
            'anime' => $work,
            'promos' => $document->promo ?? [],
            'musicVideos' => array_map(fn (array $video): array => [
                'title' => $video['title'],
                'video' => $video['video'] ?? null,
                'songTitle' => $video['meta']['title'] ?? null,
                'performer' => $video['meta']['author'] ?? null,
            ], $document->music_videos ?? []),
        ];
    }
}

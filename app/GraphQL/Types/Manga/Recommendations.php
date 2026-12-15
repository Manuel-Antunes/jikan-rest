<?php

namespace App\GraphQL\Types\Manga;

use App\GraphQL\Support\ArrayConnection;
use App\GraphQL\Support\WorkPart;
use App\Models\Anime;
use App\Models\CachedDocument;
use App\Models\Manga;

/** `recommendations`: document `manga:{id}:recommendations`, the most voted first (ties keep MyAnimeList's order). */
final class Recommendations extends WorkPart
{
    /** What a recommendation tells about the manga it recommends: the rest is loaded by @hydrate when selected. */
    private const KNOWN = ['id', 'malId', 'url', 'title', 'images', 'imageUrl'];

    protected function part(): string
    {
        return 'recommendations';
    }

    protected function shape(CachedDocument $document, Anime|Manga $work, array $args): array
    {
        $recommendations = $document->recommendations ?? [];
        usort($recommendations, fn (array $a, array $b): int => $b['votes'] <=> $a['votes']);

        return ArrayConnection::make(array_map(fn (array $recommendation): array => [
            'node' => Manga::stub([
                'mal_id' => (int) $recommendation['entry']['mal_id'],
                'url' => $recommendation['entry']['url'] ?? null,
                'title' => $recommendation['entry']['title'] ?? null,
                'images' => $recommendation['entry']['images'] ?? null,
            ], self::KNOWN),
            'votes' => $recommendation['votes'],
        ], $recommendations), $args);
    }
}

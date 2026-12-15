<?php

namespace App\GraphQL\Types\Anime;

use App\GraphQL\Support\AnimePart;
use App\Models\Anime;
use App\Models\CachedDocument;

final class Recommendations extends AnimePart
{
    /** What a recommendation tells about the anime it recommends: the rest is loaded by @hydrate when selected. */
    private const KNOWN = ['id', 'malId', 'url', 'title', 'images', 'imageUrl'];

    protected function part(): string
    {
        return 'recommendations';
    }

    protected function edges(CachedDocument $document): array
    {
        $recommendations = $document->recommendations ?? [];
        usort($recommendations, fn (array $a, array $b): int => $b['votes'] <=> $a['votes']); // stable: ties keep MyAnimeList's order

        return array_map(fn (array $recommendation): array => [
            'node' => Anime::stub([
                'mal_id' => (int) $recommendation['entry']['mal_id'],
                'url' => $recommendation['entry']['url'] ?? null,
                'title' => $recommendation['entry']['title'] ?? null,
                'images' => $recommendation['entry']['images'] ?? null,
            ], self::KNOWN),
            'votes' => $recommendation['votes'],
        ], $recommendations);
    }
}

<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Exceptions\CatalogNotFoundException;
use App\Models\Anime as AnimeModel;

final class Anime
{
    /** @param  array{by: array{id?: ?array{0: string, 1: string}, malId?: ?int}}  $args `id` arrives decoded by `@globalId(decode: ARRAY)` */
    public function __invoke(mixed $root, array $args): AnimeModel
    {
        // AnimeByValidator guarantees exactly one key
        $id = $args['by']['id'] ?? null;
        $malId = $args['by']['malId'] ?? null;

        if ($id !== null) {
            [$type, $decoded] = $id;
            $malId = $type === 'Anime' && ctype_digit(trim($decoded)) ? (int) $decoded : throw CatalogNotFoundException::notFound();
        }

        // eager, so that NOT_FOUND comes out on the root field
        $anime = AnimeModel::resolveFreshMany([$malId])[$malId];

        return match (true) {
            $anime instanceof CatalogNotFoundException => throw $anime,
            $anime === null => throw CatalogNotFoundException::notFound(),
            default => $anime,
        };
    }
}

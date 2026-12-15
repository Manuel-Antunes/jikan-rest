<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Exceptions\CatalogNotFoundException;
use App\Models\Manga as MangaModel;

final class Manga
{
    /** @param  array{by: array{id?: ?array{0: string, 1: string}, malId?: ?int}}  $args `id` arrives decoded by `@globalId(decode: ARRAY)` */
    public function __invoke(mixed $root, array $args): MangaModel
    {
        // MangaByValidator guarantees exactly one key
        $id = $args['by']['id'] ?? null;
        $malId = $args['by']['malId'] ?? null;

        if ($id !== null) {
            [$type, $decoded] = $id;
            $malId = $type === 'Manga' && ctype_digit(trim($decoded)) ? (int) $decoded : throw CatalogNotFoundException::notFound();
        }

        // eager, so that NOT_FOUND comes out on the root field
        $manga = MangaModel::resolveFreshMany([$malId])[$malId];

        return match (true) {
            $manga instanceof CatalogNotFoundException => throw $manga,
            $manga === null => throw CatalogNotFoundException::notFound(),
            default => $manga,
        };
    }
}

<?php

namespace App\GraphQL\Queries;

use App\Models\Manga;

/** `GET /random/manga`: one stored manga; null (REST's 404) when the catalog is empty. */
final class RandomManga
{
    /** @param  array{sfw?: ?bool}  $args */
    public function __invoke(mixed $root, array $args): ?Manga
    {
        return Manga::query()->random(1, $args['sfw'] ?? false)->first();
    }
}

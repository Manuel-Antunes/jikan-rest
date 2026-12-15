<?php

namespace App\GraphQL\Queries;

use App\Models\Anime;

/** `GET /random/anime`: one stored anime; null (REST's 404) when the catalog is empty. */
final class RandomAnime
{
    /** @param  array{sfw?: ?bool}  $args */
    public function __invoke(mixed $root, array $args): ?Anime
    {
        return Anime::query()->random(1, $args['sfw'] ?? false)->first();
    }
}

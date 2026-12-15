<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\WorkTop;

/** `GET /top/anime` as a connection: MyAnimeList's top or the local catalog by score (see WorkTop for the routing). */
final class TopAnimes
{
    /** @param  array<string, mixed>  $args */
    public function __invoke(mixed $root, array $args): array
    {
        return WorkTop::connection('anime', $args);
    }
}

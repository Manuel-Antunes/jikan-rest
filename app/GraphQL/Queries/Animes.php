<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\WorkSearch;

/** `GET /anime` as a connection: MyAnimeList's advanced search or the local catalog (see WorkSearch for the routing). */
final class Animes
{
    /** @param  array<string, mixed>  $args */
    public function __invoke(mixed $root, array $args): array
    {
        return WorkSearch::connection('anime', $args);
    }
}

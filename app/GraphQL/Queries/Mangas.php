<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\WorkSearch;

/** `GET /manga` as a connection: MyMangaList's advanced search or the local catalog (see WorkSearch for the routing). */
final class Mangas
{
    /** @param  array<string, mixed>  $args */
    public function __invoke(mixed $root, array $args): array
    {
        return WorkSearch::connection('manga', $args);
    }
}

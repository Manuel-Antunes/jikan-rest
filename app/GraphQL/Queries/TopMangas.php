<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\WorkTop;

/** `GET /top/manga` as a connection: MyMangaList's top or the local catalog by score (see WorkTop for the routing). */
final class TopMangas
{
    /** @param  array<string, mixed>  $args */
    public function __invoke(mixed $root, array $args): array
    {
        return WorkTop::connection('manga', $args);
    }
}

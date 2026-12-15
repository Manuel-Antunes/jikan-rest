<?php

namespace App\GraphQL\Types\SeasonYear;

/** MyAnimeList's `winter`... as the `SeasonName` enum. */
final class Seasons
{
    /** @param  array{seasons: list<string>}  $root */
    public function __invoke(array $root): array
    {
        return array_map('strtoupper', $root['seasons']);
    }
}

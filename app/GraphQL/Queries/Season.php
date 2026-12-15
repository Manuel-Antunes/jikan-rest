<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\SeasonFeed;

final class Season
{
    /** @param  array{year: int, season: string}  $args */
    public function __invoke(mixed $root, array $args): array
    {
        return SeasonFeed::connection($args['year'], strtolower($args['season']), $args);
    }
}

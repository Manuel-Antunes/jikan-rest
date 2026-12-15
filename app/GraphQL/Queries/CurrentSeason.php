<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\SeasonFeed;

final class CurrentSeason
{
    public function __invoke(mixed $root, array $args): array
    {
        [$year, $season] = SeasonFeed::ahead();

        return SeasonFeed::connection($year, $season, $args);
    }
}

<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\SeasonFeed;

final class UpcomingSeason
{
    /** MyAnimeList's page of the next season; the local catalog answers as `GET /seasons/upcoming` does (what is not yet aired). */
    public function __invoke(mixed $root, array $args): array
    {
        [$year, $season] = SeasonFeed::ahead(1);

        return SeasonFeed::connection($year, $season, $args, upcoming: true);
    }
}

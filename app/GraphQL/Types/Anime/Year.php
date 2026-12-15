<?php

namespace App\GraphQL\Types\Anime;

/** The year it started airing: the premiere's year, else the start date's (movies have no premiere season). */
final class Year
{
    public function __invoke(mixed $root): ?int
    {
        $year = $root->year ?? data_get($root, 'aired.prop.from.year');

        return $year === null ? null : (int) $year;
    }
}

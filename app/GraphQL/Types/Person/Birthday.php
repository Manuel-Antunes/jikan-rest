<?php

namespace App\GraphQL\Types\Person;

use App\Models\Person;

final class Birthday
{
    /** The stored birthday is an ISO 8601 instant (`1962-12-04T00:00:00+00:00`): the `Date` scalar takes the day, as MyAnimeList wrote it. */
    public function __invoke(Person $root): ?string
    {
        return preg_match('/^\d{4}-\d\d-\d\d/', (string) $root->birthday, $day) ? $day[0] : null;
    }
}

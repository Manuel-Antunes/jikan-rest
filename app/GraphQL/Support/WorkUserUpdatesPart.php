<?php

namespace App\GraphQL\Support;

use App\Models\Anime;
use App\Models\Manga;

/** `userUpdates`: documents `{anime|manga}:{id}:userupdates:{page}`. An update does not carry its work: it gets an `entry`. */
abstract class WorkUserUpdatesPart extends WorkPagedPart
{
    protected function part(): string
    {
        return 'userupdates';
    }

    protected function node(array $item, Anime|Manga $work): array
    {
        return $item + self::entry($work);
    }
}

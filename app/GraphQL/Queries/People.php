<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\PeopleFeed;
use App\Models\Person;

final class People
{
    /** @param  array<string, mixed>  $args */
    public function __invoke(mixed $root, array $args): array
    {
        return PeopleFeed::list(Person::class, $args);
    }
}

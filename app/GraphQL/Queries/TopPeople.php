<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\PeopleFeed;
use App\Models\Person;

final class TopPeople
{
    /** @param  array<string, mixed>  $args */
    public function __invoke(mixed $root, array $args): array
    {
        return PeopleFeed::top(Person::class, $args);
    }
}

<?php

namespace App\GraphQL\Queries;

use App\Models\Person;

final class RandomPerson
{
    /** As `GET /random/people`, but an empty catalog is `null`, not a 404. */
    public function __invoke(): ?Person
    {
        return Person::query()->random()->first();
    }
}

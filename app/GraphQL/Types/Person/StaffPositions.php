<?php

namespace App\GraphQL\Types\Person;

use App\GraphQL\Support\ArrayConnection;
use App\GraphQL\Support\PeopleCitations;
use App\Models\Person;

final class StaffPositions
{
    /** @param  array{first: int, after?: ?string}  $args */
    public function __invoke(Person $root, array $args): array
    {
        return ArrayConnection::make(array_map(fn (array $entry): array => [
            'node' => PeopleCitations::anime($entry['anime']),
            'positions' => PeopleCitations::positions($entry['position'] ?? null),
        ], $root->anime_staff_positions ?? []), $args);
    }
}

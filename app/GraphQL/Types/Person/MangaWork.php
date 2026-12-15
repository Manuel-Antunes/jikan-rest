<?php

namespace App\GraphQL\Types\Person;

use App\GraphQL\Support\ArrayConnection;
use App\GraphQL\Support\PeopleCitations;
use App\Models\Person;

final class MangaWork
{
    /** @param  array{first: int, after?: ?string}  $args */
    public function __invoke(Person $root, array $args): array
    {
        return ArrayConnection::make(array_map(fn (array $entry): array => [
            'node' => PeopleCitations::manga($entry['manga']),
            'position' => (string) ($entry['position'] ?? ''),
        ], $root->published_manga ?? []), $args);
    }
}

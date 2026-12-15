<?php

namespace App\GraphQL\Types\Character;

use App\GraphQL\Support\ArrayConnection;
use App\GraphQL\Support\PeopleCitations;
use App\Models\Character;

final class Animeography
{
    /** @param  array{first: int, after?: ?string}  $args */
    public function __invoke(Character $root, array $args): array
    {
        return ArrayConnection::make(array_map(fn (array $entry): array => [
            'node' => PeopleCitations::anime($entry['anime']),
            'role' => (string) ($entry['role'] ?? ''),
        ], $root->animeography ?? []), $args);
    }
}

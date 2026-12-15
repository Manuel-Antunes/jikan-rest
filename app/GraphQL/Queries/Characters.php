<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\PeopleFeed;
use App\Models\Character;

final class Characters
{
    /** @param  array<string, mixed>  $args */
    public function __invoke(mixed $root, array $args): array
    {
        return PeopleFeed::list(Character::class, $args);
    }
}

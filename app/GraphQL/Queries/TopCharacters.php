<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\PeopleFeed;
use App\Models\Character;

final class TopCharacters
{
    /** @param  array<string, mixed>  $args */
    public function __invoke(mixed $root, array $args): array
    {
        return PeopleFeed::top(Character::class, $args);
    }
}

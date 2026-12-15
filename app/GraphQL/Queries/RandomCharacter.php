<?php

namespace App\GraphQL\Queries;

use App\Models\Character;

final class RandomCharacter
{
    /** As `GET /random/characters`, but an empty catalog is `null`, not a 404. */
    public function __invoke(): ?Character
    {
        return Character::query()->random()->first();
    }
}

<?php

namespace App\GraphQL\Queries;

use App\Models\Profile;

final class RandomMyAnimeListUser
{
    /** As `GET /random/users`: any member of the catalog (null while it has none), never MyAnimeList. */
    public function __invoke(): ?Profile
    {
        return Profile::query()->random()->first();
    }
}

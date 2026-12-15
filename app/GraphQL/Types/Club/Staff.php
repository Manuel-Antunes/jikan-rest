<?php

namespace App\GraphQL\Types\Club;

use App\GraphQL\Support\CommunityNodes;
use App\Models\Club;
use App\Models\Profile;

/** `GET /clubs/{id}/staff`, read from the club document: MyAnimeList names an officer by `name` (the username) and `url`. */
final class Staff
{
    /** @return list<Profile> */
    public function __invoke(Club $root): array
    {
        return array_values(array_filter(array_map(
            fn (array $officer) => CommunityNodes::user(['username' => $officer['name'] ?? null, 'url' => $officer['url'] ?? null]),
            $root->staff ?? [],
        )));
    }
}

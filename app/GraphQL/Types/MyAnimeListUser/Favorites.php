<?php

namespace App\GraphQL\Types\MyAnimeListUser;

use App\GraphQL\Support\CommunityNodes;
use App\Models\Profile;

/** `GET /users/{username}/favorites`, read from the profile document, as stubs. */
final class Favorites
{
    public function __invoke(Profile $root): ?array
    {
        $favorites = $root->favorites;

        return $favorites === null ? null : [
            'animes' => array_map(fn (array $entry) => CommunityNodes::work($entry, 'anime'), $favorites['anime'] ?? []),
            'mangas' => array_map(fn (array $entry) => CommunityNodes::work($entry, 'manga'), $favorites['manga'] ?? []),
            'characters' => array_map(CommunityNodes::character(...), $favorites['characters'] ?? []),
            'people' => array_map(CommunityNodes::person(...), $favorites['people'] ?? []),
        ];
    }
}

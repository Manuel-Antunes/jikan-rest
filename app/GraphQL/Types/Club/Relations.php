<?php

namespace App\GraphQL\Types\Club;

use App\GraphQL\Support\CommunityNodes;
use App\Models\Club;

/** `GET /clubs/{id}/relations`, read from the club document (`anime`, `manga`, `characters`), as stubs. */
final class Relations
{
    public function __invoke(Club $root): array
    {
        return [
            'animes' => array_map(fn (array $entry) => CommunityNodes::work($entry, 'anime'), $root->anime ?? []),
            'mangas' => array_map(fn (array $entry) => CommunityNodes::work($entry, 'manga'), $root->manga ?? []),
            'characters' => array_map(CommunityNodes::character(...), $root->characters ?? []),
        ];
    }
}

<?php

namespace App\GraphQL\Types\MyAnimeListUser;

use App\GraphQL\Support\CommunityFields;
use App\Models\Profile;

/** `GET /users/{username}/updates`, read from the profile document (`last_updates`), the newest first. The member is added as `user`. */
final class Updates
{
    /** @return list<array<string, mixed>>|null */
    public function __invoke(Profile $root): ?array
    {
        $updates = $root->last_updates;
        if ($updates === null) {
            return null;
        }
        $me = ['username' => $root->username, 'url' => $root->url, 'images' => $root->images];
        $all = array_map(fn (array $update): array => [...$update, 'user' => $me], [...($updates['anime'] ?? []), ...($updates['manga'] ?? [])]);
        usort($all, fn (array $a, array $b): int => CommunityFields::carbon($b['date'] ?? null)?->timestamp <=> CommunityFields::carbon($a['date'] ?? null)?->timestamp);

        return $all;
    }
}

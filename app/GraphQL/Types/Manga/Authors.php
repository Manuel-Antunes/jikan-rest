<?php

namespace App\GraphQL\Types\Manga;

use App\Models\Manga;
use App\Models\Person;

/**
 * `authors`: the `authors` of the manga document. MyAnimeList's page links each author without saying what they did
 * (story, art): `role` stays null.
 */
final class Authors
{
    private const KNOWN = ['id', 'malId', 'name', 'url'];

    public function __invoke(Manga $root): array
    {
        return array_map(fn (array $author): array => [
            'person' => Person::stub(['mal_id' => (int) $author['mal_id'], 'name' => $author['name'] ?? null, 'url' => $author['url'] ?? null], self::KNOWN),
            'role' => null,
        ], $root->authors ?? []);
    }
}

<?php

namespace App\GraphQL\Support;

use App\Models\Anime;
use App\Models\Manga;

/** `relations(first, after)` of an Anime or Manga: `related` flattened into a connection of stubs, no I/O. */
abstract class WorkRelations
{
    private const KNOWN = ['id', 'malId', 'url', 'title'];

    /** @param  array{first: int, after?: ?string}  $args */
    public function __invoke(mixed $root, array $args): array
    {
        $relations = [];
        foreach ($root->related ?? [] as $group) {
            foreach ($group['entry'] ?? [] as $entry) {
                $stub = match ($entry['type'] ?? null) {
                    'anime' => Anime::stub(self::attributes($entry), self::KNOWN),
                    'manga' => Manga::stub(self::attributes($entry), self::KNOWN),
                    default => null, // not a work we serve
                };
                if ($stub !== null) {
                    $relations[] = ['relation' => $group['relation'], 'node' => $stub];
                }
            }
        }

        return ArrayConnection::make($relations, $args);
    }

    private static function attributes(array $entry): array
    {
        return ['mal_id' => (int) $entry['mal_id'], 'url' => $entry['url'] ?? null, 'title' => $entry['name'] ?? null];
    }
}

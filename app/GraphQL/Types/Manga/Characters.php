<?php

namespace App\GraphQL\Types\Manga;

use App\GraphQL\Support\ArrayConnection;
use App\GraphQL\Support\PeopleCitations;
use App\GraphQL\Support\WorkPart;
use App\Models\Anime;
use App\Models\CachedDocument;
use App\Models\Manga;

/** `characters`: document `manga:{id}:characters`, in the order of MyAnimeList. */
final class Characters extends WorkPart
{
    protected function part(): string
    {
        return 'characters';
    }

    protected function shape(CachedDocument $document, Anime|Manga $work, array $args): array
    {
        return ArrayConnection::make(array_map(fn (array $entry): array => [
            'node' => PeopleCitations::character($entry['character']),
            'role' => $entry['role'],
        ], $document->characters ?? []), $args);
    }
}

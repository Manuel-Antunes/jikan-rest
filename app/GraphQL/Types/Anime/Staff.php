<?php

namespace App\GraphQL\Types\Anime;

use App\GraphQL\Support\ArrayConnection;
use App\GraphQL\Support\PeopleCitations;
use App\GraphQL\Support\WorkPart;
use App\Models\Anime;
use App\Models\CachedDocument;
use App\Models\Manga;

/** `staff`: the `staff` of the characters document (`anime:{id}:characters`, which REST's /staff route reads too). */
final class Staff extends WorkPart
{
    protected function part(): string
    {
        return 'characters';
    }

    protected function shape(CachedDocument $document, Anime|Manga $work, array $args): array
    {
        return ArrayConnection::make(array_map(fn (array $entry): array => [
            'node' => PeopleCitations::person($entry['person']),
            'positions' => $entry['positions'] ?? [],
        ], $document->staff ?? []), $args);
    }
}

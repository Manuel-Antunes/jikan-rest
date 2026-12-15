<?php

namespace App\GraphQL\Types\Anime;

use App\GraphQL\Support\AnimePart;
use App\GraphQL\Support\PeopleCitations;
use App\Models\CachedDocument;

final class Characters extends AnimePart
{
    protected function part(): string
    {
        return 'characters';
    }

    protected function edges(CachedDocument $document): array
    {
        return array_map(fn (array $entry): array => [
            'node' => PeopleCitations::character($entry['character']),
            'role' => $entry['role'],
            'favorites' => $entry['favorites'] ?? null,
            'voice_actors' => $entry['voice_actors'] ?? [],
        ], $document->characters ?? []);
    }
}

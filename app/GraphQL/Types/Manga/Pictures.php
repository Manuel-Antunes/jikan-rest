<?php

namespace App\GraphQL\Types\Manga;

use App\GraphQL\Support\ArrayConnection;
use App\GraphQL\Support\WorkPart;
use App\Models\Anime;
use App\Models\CachedDocument;
use App\Models\Manga;

/** `pictures`: document `manga:{id}:pictures`. */
final class Pictures extends WorkPart
{
    protected function part(): string
    {
        return 'pictures';
    }

    protected function shape(CachedDocument $document, Anime|Manga $work, array $args): array
    {
        return ArrayConnection::make(array_map(fn (array $picture): array => ['node' => $picture], $document->pictures ?? []), $args);
    }
}

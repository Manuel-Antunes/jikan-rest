<?php

namespace App\GraphQL\Types\Anime;

use App\GraphQL\Support\AnimePart;
use App\Models\CachedDocument;

final class Pictures extends AnimePart
{
    protected function part(): string
    {
        return 'pictures';
    }

    protected function edges(CachedDocument $document): array
    {
        return array_map(fn (array $picture): array => ['node' => $picture], $document->pictures ?? []);
    }
}

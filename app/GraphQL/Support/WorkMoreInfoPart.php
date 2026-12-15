<?php

namespace App\GraphQL\Support;

use App\Models\Anime;
use App\Models\CachedDocument;
use App\Models\Manga;

/** `moreInfo`: document `{anime|manga}:{id}:moreinfo`. */
abstract class WorkMoreInfoPart extends WorkPart
{
    protected function part(): string
    {
        return 'moreinfo';
    }

    protected function shape(CachedDocument $document, Anime|Manga $work, array $args): ?string
    {
        return $document->getAttribute('moreinfo');
    }
}

<?php

namespace App\GraphQL\Support;

use App\Models\Anime;
use App\Models\CachedDocument;
use App\Models\Manga;

/** `statistics`: document `{anime|manga}:{id}:stats`. MyAnimeList's watching/reading is `inProgress`, plan_to_* is `planned`. */
abstract class WorkStatisticsPart extends WorkPart
{
    protected function part(): string
    {
        return 'stats';
    }

    protected function shape(CachedDocument $document, Anime|Manga $work, array $args): array
    {
        $in = $work instanceof Anime ? ['watching', 'plan_to_watch'] : ['reading', 'plan_to_read'];

        return [
            'inProgress' => (int) $document->getAttribute($in[0]),
            'completed' => (int) $document->getAttribute('completed'),
            'onHold' => (int) $document->getAttribute('on_hold'),
            'dropped' => (int) $document->getAttribute('dropped'),
            'planned' => (int) $document->getAttribute($in[1]),
            'total' => (int) $document->getAttribute('total'),
            'scores' => $document->getAttribute('scores') ?? [],
        ];
    }
}

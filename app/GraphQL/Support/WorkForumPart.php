<?php

namespace App\GraphQL\Support;

use App\Models\Anime;
use App\Models\CachedDocument;
use App\Models\Manga;
use GraphQL\Error\UserError;

/** `forumTopics(filter)`: document `{anime|manga}:{id}:forum:{all|episode|other}`. */
abstract class WorkForumPart extends WorkPart
{
    protected function part(): string
    {
        return 'forum';
    }

    /** The filter that is the other media's: `CHAPTER` for an anime, `EPISODE` for a manga. */
    abstract protected function foreignFilter(): string;

    protected function options(array $args): array
    {
        $filter = $args['filter'] ?? 'ALL';
        if ($filter === $this->foreignFilter()) {
            throw new UserError("The forum filter {$filter} does not apply to this media.");
        }

        return ['filter' => match ($filter) {
            'ALL' => 'all',
            'EPISODE', 'CHAPTER' => 'episode', // MyAnimeList's manga request knows `episode` too, not `chapters`
            default => 'other',
        }];
    }

    protected function shape(CachedDocument $document, Anime|Manga $work, array $args): array
    {
        return $document->topics ?? [];
    }
}

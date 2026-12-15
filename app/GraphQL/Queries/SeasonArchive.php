<?php

namespace App\GraphQL\Queries;

use App\Models\CachedDocument;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\SeasonList\SeasonListRequest;

final class SeasonArchive
{
    public function __invoke(): array
    {
        // the document `GET /seasons` stores
        $archive = CachedDocument::resolve(
            'season_archive',
            CachedDocument::key('seasons', 'archive'),
            fn (MalClient $jikan) => $jikan->getSeasonList(new SeasonListRequest),
            ttlSeconds: config('jikan.feed_ttl'),
        );

        return collect($archive->getAttribute('results'))->sortByDesc('year')->values()->all();
    }
}

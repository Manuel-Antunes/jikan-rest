<?php

namespace App\Features;

use App\Dto\QueryRecentlyAddedEpisodesCommand;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Watch\RecentEpisodesRequest;

/**
 * @extends DocumentLookupHandler<QueryRecentlyAddedEpisodesCommand, JsonResponse>
 */
final class QueryRecentlyAddedEpisodesHandler extends DocumentLookupHandler
{
    public function requestClass(): string
    {
        return QueryRecentlyAddedEpisodesCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        return CachedDocument::resolve(
            'watch',
            CachedDocument::key('watch', 'episodes', 'recent'),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getRecentEpisodes(new RecentEpisodesRequest)
        );
    }
}

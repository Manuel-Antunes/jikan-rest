<?php

namespace App\Features;

use App\Dto\QueryPopularEpisodesCommand;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Watch\PopularEpisodesRequest;

/**
 * @extends DocumentLookupHandler<QueryPopularEpisodesCommand, JsonResponse>
 */
final class QueryPopularEpisodesHandler extends DocumentLookupHandler
{
    public function requestClass(): string
    {
        return QueryPopularEpisodesCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        return CachedDocument::resolve(
            'watch',
            CachedDocument::key('watch', 'episodes', 'popular'),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getPopularEpisodes(new PopularEpisodesRequest)
        );
    }
}

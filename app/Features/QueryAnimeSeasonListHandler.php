<?php

namespace App\Features;

use App\Dto\QueryAnimeSeasonListCommand;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\SeasonList\SeasonListRequest;

/**
 * @extends DocumentLookupHandler<QueryAnimeSeasonListCommand, JsonResponse>
 */
final class QueryAnimeSeasonListHandler extends DocumentLookupHandler
{
    public function requestClass(): string
    {
        return QueryAnimeSeasonListCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        return CachedDocument::resolve(
            'season_archive',
            CachedDocument::key('seasons', 'archive'),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getSeasonList(new SeasonListRequest)
        );
    }
}

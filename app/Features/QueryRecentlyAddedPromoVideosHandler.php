<?php

namespace App\Features;

use App\Dto\QueryRecentlyAddedPromoVideosCommand;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Watch\RecentPromotionalVideosRequest;

/**
 * @extends DocumentLookupHandler<QueryRecentlyAddedPromoVideosCommand, JsonResponse>
 */
final class QueryRecentlyAddedPromoVideosHandler extends DocumentLookupHandler
{
    public function requestClass(): string
    {
        return QueryRecentlyAddedPromoVideosCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        return CachedDocument::resolve(
            'watch',
            CachedDocument::key('watch', 'promos', 'recent', $requestParams->get('page', 1)),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getRecentPromotionalVideos(new RecentPromotionalVideosRequest($page)),
            $requestParams->get('page', 1)
        );
    }
}

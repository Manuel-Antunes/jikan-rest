<?php

namespace App\Features;

use App\Dto\QueryPopularPromoVideosCommand;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Watch\PopularPromotionalVideosRequest;

/**
 * @extends DocumentLookupHandler<QueryPopularPromoVideosCommand, JsonResponse>
 */
final class QueryPopularPromoVideosHandler extends DocumentLookupHandler
{
    public function requestClass(): string
    {
        return QueryPopularPromoVideosCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        return CachedDocument::resolve(
            'watch',
            CachedDocument::key('watch', 'promos', 'popular'),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getPopularPromotionalVideos(new PopularPromotionalVideosRequest)
        );
    }
}

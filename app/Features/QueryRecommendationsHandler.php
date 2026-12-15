<?php

namespace App\Features;

use App\Contracts\DataRequest;
use App\Http\Resources\V4\ResultsResource;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Recommendations\RecentRecommendationsRequest;

/**
 * @template TRequest of DataRequest<ResultsResource>
 *
 * @extends DocumentLookupHandler<TRequest, ResultsResource>
 */
abstract class QueryRecommendationsHandler extends DocumentLookupHandler
{
    abstract protected function recommendationType(): string;

    protected function document(Collection $requestParams): JikanApiModel
    {
        return CachedDocument::resolve(
            'recommendations',
            CachedDocument::key('recommendations', $this->recommendationType(), $requestParams->get('page', 1)),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getRecentRecommendations(new RecentRecommendationsRequest(
                $this->recommendationType(), $page
            )),
            $requestParams->get('page', 1)
        );
    }
}

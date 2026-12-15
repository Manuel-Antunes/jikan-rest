<?php

namespace App\Features;

use App\Contracts\DataRequest;
use App\Enums\ReviewTypeEnum;
use App\Features\Concerns\ResolvesMediaReviewParams;
use App\Http\Resources\V4\ResultsResource;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Reviews\ReviewsRequest;

/**
 * @template TRequest of DataRequest<ResultsResource>
 *
 * @extends DocumentLookupHandler<TRequest, ResultsResource>
 */
abstract class QueryReviewsHandler extends DocumentLookupHandler
{
    use ResolvesMediaReviewParams;

    abstract protected function reviewType(): ReviewTypeEnum;

    protected function document(Collection $requestParams): JikanApiModel
    {
        $reviewRequestParams = $this->getReviewRequestParams($requestParams);
        extract($reviewRequestParams);

        // no page in the key: the request has always asked MyAnimeList for page 1
        return CachedDocument::resolve(
            'reviews',
            CachedDocument::key('reviews', $this->reviewType(), $sort, $spoilers, $preliminary),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getReviews(
                new ReviewsRequest(
                    $this->reviewType()->value,
                    $page,
                    $sort,
                    $spoilers,
                    $preliminary
                )
            )
        );
    }
}

<?php

namespace App\Features;

use App\Dto\QueryTopReviewsCommand;
use App\Enums\TopReviewsTypeEnum;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Jikan\Helper\Constants;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Reviews\ReviewsRequest;

/**
 * @extends DocumentLookupHandler<QueryTopReviewsCommand, JsonResponse>
 */
final class QueryTopReviewsHandler extends DocumentLookupHandler
{
    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return QueryTopReviewsCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $type = $requestParams->get('type', TopReviewsTypeEnum::anime()->value);
        $spoilers = $requestParams->get('spoilers', true);
        $preliminary = $requestParams->get('preliminary', true);

        return CachedDocument::resolve(
            'common',
            CachedDocument::key('reviews', 'top', $type, $spoilers, $preliminary, $requestParams->get('page', 1)),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getReviews(new ReviewsRequest(ensureEnumPrimitiveValue($type), $page, Constants::REVIEWS_SORT_MOST_VOTED, $spoilers, $preliminary)),
            $requestParams->get('page'));
    }
}

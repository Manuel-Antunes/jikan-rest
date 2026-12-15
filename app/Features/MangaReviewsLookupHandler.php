<?php

namespace App\Features;

use App\Dto\MangaReviewsLookupCommand;
use App\Features\Concerns\ResolvesMediaReviewParams;
use App\Http\Resources\V4\ReviewsResource;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Manga\MangaReviewsRequest;

/**
 * @extends DocumentLookupHandler<MangaReviewsLookupCommand, JsonResponse>
 */
final class MangaReviewsLookupHandler extends DocumentLookupHandler
{
    use ResolvesMediaReviewParams;

    public function requestClass(): string
    {
        return MangaReviewsLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new ReviewsResource($results);
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $reviewRequestParams = $this->getReviewRequestParams($requestParams);
        // import array members as variables into the current scope's symbol table
        extract($reviewRequestParams);

        return CachedDocument::resolve(
            'manga_reviews',
            CachedDocument::key('manga', $id, 'reviews', $page, $sort, $spoilers, $preliminary),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getMangaReviews(new MangaReviewsRequest(
                $id, $page, $sort, $spoilers, $preliminary
            )),
            $requestParams->get('page', 1)
        );
    }
}

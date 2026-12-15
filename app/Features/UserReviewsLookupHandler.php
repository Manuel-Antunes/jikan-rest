<?php

namespace App\Features;

use App\Dto\UserReviewsLookupCommand;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\User\UserReviewsRequest;

/**
 * @extends DocumentLookupHandler<UserReviewsLookupCommand, JsonResponse>
 */
final class UserReviewsLookupHandler extends DocumentLookupHandler
{
    public function requestClass(): string
    {
        return UserReviewsLookupCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $username = $requestParams->get('username');

        return CachedDocument::resolve(
            'users_reviews',
            CachedDocument::key('users', $username, 'reviews', $requestParams->get('page', 1)),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getUserReviews(
                new UserReviewsRequest(
                    $username,
                    $page,
                )
            ),
            $requestParams->get('page', 1)
        );
    }
}

<?php

namespace App\Features;

use App\Dto\UserRecommendationsLookupCommand;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\User\UserRecommendationsRequest;

/**
 * @extends DocumentLookupHandler<UserRecommendationsLookupCommand, JsonResponse>
 */
final class UserRecommendationsLookupHandler extends DocumentLookupHandler
{
    public function requestClass(): string
    {
        return UserRecommendationsLookupCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $username = $requestParams->get('username');

        return CachedDocument::resolve(
            'users_recommendations',
            CachedDocument::key('users', $username, 'recommendations', $requestParams->get('page', 1)),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getUserRecommendations(new UserRecommendationsRequest($username, $page)),
            $requestParams->get('page', 1)
        );
    }
}

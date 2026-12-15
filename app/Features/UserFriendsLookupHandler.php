<?php

namespace App\Features;

use App\Dto\UserFriendsLookupCommand;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\User\UserFriendsRequest;

/**
 * @extends DocumentLookupHandler<UserFriendsLookupCommand, JsonResponse>
 */
final class UserFriendsLookupHandler extends DocumentLookupHandler
{
    public function requestClass(): string
    {
        return UserFriendsLookupCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $username = $requestParams->get('username');

        return CachedDocument::resolve(
            'users_friends',
            CachedDocument::key('users', $username, 'friends', $requestParams->get('page', 1)),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getUserFriends(new UserFriendsRequest($username, $page)),
            $requestParams->get('page', 1)
        );
    }
}

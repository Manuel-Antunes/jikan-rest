<?php

namespace App\Features;

use App\Dto\UserClubsLookupCommand;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\User\UserClubsRequest;

/**
 * @extends DocumentLookupHandler<UserClubsLookupCommand, JsonResponse>
 */
final class UserClubsLookupHandler extends DocumentLookupHandler
{
    public function requestClass(): string
    {
        return UserClubsLookupCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $username = $requestParams->get('username');

        return CachedDocument::resolve(
            'users_clubs',
            CachedDocument::key('users', $username, 'clubs'),
            fn (MalClient $jikan, ?int $page = null) => ['results' => $jikan->getUserClubs(new UserClubsRequest($username))]
        );
    }
}

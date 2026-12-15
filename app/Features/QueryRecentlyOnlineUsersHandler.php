<?php

namespace App\Features;

use App\Dto\QueryRecentlyOnlineUsersCommand;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\User\RecentlyOnlineUsersRequest;

/**
 * @extends DocumentLookupHandler<QueryRecentlyOnlineUsersCommand, JsonResponse>
 */
final class QueryRecentlyOnlineUsersHandler extends DocumentLookupHandler
{
    public function requestClass(): string
    {
        return QueryRecentlyOnlineUsersCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        return CachedDocument::resolve(
            'users_recently_online',
            CachedDocument::key('users', 'recentlyonline'),
            fn (MalClient $jikan, ?int $page = null) => ['results' => $jikan->getRecentOnlineUsers(new RecentlyOnlineUsersRequest)]
        );
    }
}

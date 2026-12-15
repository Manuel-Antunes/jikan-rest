<?php

namespace App\Features;

use App\Dto\UserHistoryLookupCommand;
use App\Http\Resources\V4\ProfileHistoryResource;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\User\UserHistoryRequest;

/**
 * @extends DocumentLookupHandler<UserHistoryLookupCommand>
 */
final class UserHistoryLookupHandler extends DocumentLookupHandler
{
    public function requestClass(): string
    {
        return UserHistoryLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new ProfileHistoryResource($results);
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $type = $requestParams->get('type');
        $username = $requestParams->get('username');

        return CachedDocument::resolve(
            'users_history',
            CachedDocument::key('users', $username, 'history', $type),
            fn (MalClient $jikan, ?int $page = null) => ['history' => $jikan->getUserHistory(new UserHistoryRequest(
                $username, $type
            ))]
        );
    }
}

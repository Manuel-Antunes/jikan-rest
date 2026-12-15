<?php

namespace App\Features;

use App\Dto\UserByIdLookupCommand;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\User\UsernameByIdRequest;

/**
 * @extends DocumentLookupHandler<UserByIdLookupCommand, JsonResponse>
 */
final class UserByIdLookupHandler extends DocumentLookupHandler
{
    public function requestClass(): string
    {
        return UserByIdLookupCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        return CachedDocument::resolve(
            'common',
            CachedDocument::key('users', 'byid', $requestParams->get('id')),
            fn (MalClient $jikan, ?int $page = null) => collect(['results' => $jikan->getUsernameById(new UsernameByIdRequest($requestParams->get('id')))])
        );
    }
}

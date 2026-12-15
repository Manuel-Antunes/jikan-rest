<?php

namespace App\Features;

use App\Dto\UsersSearchCommand;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Search\UserSearchRequest;

/**
 * @extends DocumentLookupHandler<UsersSearchCommand, JsonResponse>
 */
final class UserSearchHandler extends DocumentLookupHandler
{
    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return UsersSearchCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        return CachedDocument::resolve(
            'common',
            CachedDocument::key('users', 'search', sha1(json_encode([$requestParams->get('q'), $requestParams->get('gender')?->label, $requestParams->get('location'), $requestParams->get('minAge'), $requestParams->get('maxAge')])), $requestParams->get('page', 1)),
            fn (MalClient $jikan, int $page) => $jikan->getUserSearch((new UserSearchRequest)
                ->setQuery($requestParams->get('q'))
                ->setGender($requestParams->get('gender') ? $requestParams->get('gender')->label : null)
                ->setLocation($requestParams->get('location'))
                ->setMaxAge($requestParams->get('maxAge'))
                ->setMinAge($requestParams->get('minAge'))
                ->setPage($page)),
            $requestParams->get('page')
        );
    }
}

<?php

namespace App\Features;

use App\Dto\ClubMembersLookupCommand;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Club\UserListRequest;

/**
 * @extends DocumentLookupHandler<ClubMembersLookupCommand, JsonResponse>
 */
final class ClubMembersLookupHandler extends DocumentLookupHandler
{
    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return ClubMembersLookupCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');

        return CachedDocument::resolve(
            'clubs_members',
            CachedDocument::key('clubs', $id, 'members', $requestParams->get('page', 1)),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getClubUsers(new UserListRequest($id, $page)),
            $requestParams->get('page', 1)
        );
    }
}

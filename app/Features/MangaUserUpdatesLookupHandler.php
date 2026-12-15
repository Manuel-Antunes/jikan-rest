<?php

namespace App\Features;

use App\Dto\MangaUserUpdatesLookupCommand;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Manga\MangaRecentlyUpdatedByUsersRequest;

/**
 * @extends DocumentLookupHandler<MangaUserUpdatesLookupCommand, JsonResponse>
 */
final class MangaUserUpdatesLookupHandler extends DocumentLookupHandler
{
    public function requestClass(): string
    {
        return MangaUserUpdatesLookupCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');

        return CachedDocument::resolve(
            'manga_userupdates',
            CachedDocument::key('manga', $id, 'userupdates', $requestParams->get('page', 1)),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getMangaRecentlyUpdatedByUsers(new MangaRecentlyUpdatedByUsersRequest($id, $page)),
            $requestParams->get('page', 1)
        );
    }
}

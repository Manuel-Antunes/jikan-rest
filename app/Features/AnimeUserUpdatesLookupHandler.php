<?php

namespace App\Features;

use App\Dto\AnimeUserUpdatesLookupCommand;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Anime\AnimeRecentlyUpdatedByUsersRequest;

/**
 * @extends DocumentLookupHandler<AnimeUserUpdatesLookupCommand, JsonResponse>
 */
final class AnimeUserUpdatesLookupHandler extends DocumentLookupHandler
{
    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return AnimeUserUpdatesLookupCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');

        return CachedDocument::resolve(
            'anime_userupdates',
            CachedDocument::key('anime', $id, 'userupdates', $requestParams->get('page', 1)),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getAnimeRecentlyUpdatedByUsers(
                new AnimeRecentlyUpdatedByUsersRequest($id, $page)
            ),
            $requestParams->get('page', 1)
        );
    }
}

<?php

namespace App\Features;

use App\Dto\AnimeStaffLookupCommand;
use App\Http\Resources\V4\AnimeStaffResource;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Anime\AnimeCharactersAndStaffRequest;

/**
 * @extends DocumentLookupHandler<AnimeStaffLookupCommand, JsonResponse>
 */
final class AnimeStaffLookupHandler extends DocumentLookupHandler
{
    protected function resource(JikanApiModel $results): JsonResource
    {
        return new AnimeStaffResource($results);
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return AnimeStaffLookupCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');

        return CachedDocument::resolve(
            'anime_characters_staff',
            CachedDocument::key('anime', $id, 'characters'),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getAnimeCharactersAndStaff(new AnimeCharactersAndStaffRequest($id))
        );
    }
}

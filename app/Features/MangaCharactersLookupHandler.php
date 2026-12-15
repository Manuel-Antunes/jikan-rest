<?php

namespace App\Features;

use App\Dto\MangaCharactersLookupCommand;
use App\Http\Resources\V4\MangaCharactersResource;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Manga\MangaCharactersRequest;

/**
 * @extends DocumentLookupHandler<MangaCharactersLookupCommand, JsonResponse>
 */
final class MangaCharactersLookupHandler extends DocumentLookupHandler
{
    public function requestClass(): string
    {
        return MangaCharactersLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new MangaCharactersResource($results);
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');

        return CachedDocument::resolve(
            'manga_characters',
            CachedDocument::key('manga', $id, 'characters'),
            fn (MalClient $jikan, ?int $page = null) => ['characters' => $jikan->getMangaCharacters(new MangaCharactersRequest($id))]
        );
    }
}

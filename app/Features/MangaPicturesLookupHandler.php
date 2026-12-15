<?php

namespace App\Features;

use App\Dto\MangaPicturesLookupCommand;
use App\Http\Resources\V4\PicturesResource;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Manga\MangaPicturesRequest;

/**
 * @extends DocumentLookupHandler<MangaPicturesLookupCommand, JsonResponse>
 */
final class MangaPicturesLookupHandler extends DocumentLookupHandler
{
    public function requestClass(): string
    {
        return MangaPicturesLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new PicturesResource($results);
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');

        return CachedDocument::resolve(
            'manga_pictures',
            CachedDocument::key('manga', $id, 'pictures'),
            fn (MalClient $jikan, ?int $page = null) => collect(
                ['pictures' => $jikan->getMangaPictures(new MangaPicturesRequest($id))]
            )
        );
    }
}

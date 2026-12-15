<?php

namespace App\Features;

use App\Dto\MangaMoreInfoLookupCommand;
use App\Http\Resources\V4\MoreInfoResource;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Manga\MangaMoreInfoRequest;

/**
 * @extends DocumentLookupHandler<MangaMoreInfoLookupCommand, JsonResponse>
 */
final class MangaMoreInfoLookupHandler extends DocumentLookupHandler
{
    public function requestClass(): string
    {
        return MangaMoreInfoLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new MoreInfoResource($results);
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');

        return CachedDocument::resolve(
            'manga_moreinfo',
            CachedDocument::key('manga', $id, 'moreinfo'),
            fn (MalClient $jikan, ?int $page = null) => collect(
                ['moreinfo' => $jikan->getMangaMoreInfo(new MangaMoreInfoRequest($id))]
            )
        );
    }
}

<?php

namespace App\Features;

use App\Dto\MangaNewsLookupCommand;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Manga\MangaNewsRequest;

/**
 * @extends DocumentLookupHandler<MangaNewsLookupCommand, JsonResponse>
 */
final class MangaNewsLookupHandler extends DocumentLookupHandler
{
    public function requestClass(): string
    {
        return MangaNewsLookupCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');

        return CachedDocument::resolve(
            'manga_news',
            CachedDocument::key('manga', $id, 'news', $requestParams->get('page', 1)),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getNewsList(new MangaNewsRequest($id, $page)),
            $requestParams->get('page', 1)
        );
    }
}

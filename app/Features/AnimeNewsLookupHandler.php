<?php

namespace App\Features;

use App\Dto\AnimeNewsLookupCommand;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Anime\AnimeNewsRequest;

/**
 * @extends DocumentLookupHandler<AnimeNewsLookupCommand, JsonResponse>
 */
final class AnimeNewsLookupHandler extends DocumentLookupHandler
{
    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return AnimeNewsLookupCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');

        return CachedDocument::resolve(
            'anime_news',
            CachedDocument::key('anime', $id, 'news', $requestParams->get('page', 1)),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getNewsList(new AnimeNewsRequest($id, $page)),
            $requestParams->get('page', 1)
        );
    }
}

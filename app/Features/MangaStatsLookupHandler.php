<?php

namespace App\Features;

use App\Dto\MangaStatsLookupCommand;
use App\Http\Resources\V4\MangaStatisticsResource;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Manga\MangaStatsRequest;

/**
 * @extends DocumentLookupHandler<MangaStatsLookupCommand, JsonResponse>
 */
final class MangaStatsLookupHandler extends DocumentLookupHandler
{
    public function requestClass(): string
    {
        return MangaStatsLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new MangaStatisticsResource($results);
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');

        return CachedDocument::resolve(
            'manga_stats',
            CachedDocument::key('manga', $id, 'stats'),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getMangaStats(new MangaStatsRequest($id))
        );
    }
}

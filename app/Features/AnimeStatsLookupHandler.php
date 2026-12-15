<?php

namespace App\Features;

use App\Dto\AnimeStatsLookupCommand;
use App\Http\Resources\V4\AnimeStatisticsResource;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Anime\AnimeStatsRequest;

/**
 * @extends DocumentLookupHandler<AnimeStatsLookupCommand, JsonResponse>
 */
final class AnimeStatsLookupHandler extends DocumentLookupHandler
{
    protected function resource(JikanApiModel $results): JsonResource
    {
        return new AnimeStatisticsResource(
            $results
        );
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return AnimeStatsLookupCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');

        return CachedDocument::resolve(
            'anime_stats',
            CachedDocument::key('anime', $id, 'stats'),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getAnimeStats(new AnimeStatsRequest($id))
        );
    }
}

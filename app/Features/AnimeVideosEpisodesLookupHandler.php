<?php

namespace App\Features;

use App\Dto\AnimeVideosEpisodesLookupCommand;
use App\Http\Resources\V4\AnimeEpisodesResource;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Anime\AnimeVideosEpisodesRequest;

/**
 * @extends DocumentLookupHandler<AnimeVideosEpisodesLookupCommand, JsonResponse>
 */
final class AnimeVideosEpisodesLookupHandler extends DocumentLookupHandler
{
    protected function resource(JikanApiModel $results): JsonResource
    {
        return new AnimeEpisodesResource(
            $results
        );
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return AnimeVideosEpisodesLookupCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');

        return CachedDocument::resolve(
            'anime_videos_episodes',
            CachedDocument::key('anime', $id, 'videos', 'episodes', $requestParams->get('page', 1)),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getAnimeVideosEpisodes(new AnimeVideosEpisodesRequest($id, $page)),
            $requestParams->get('page', 1)
        );
    }
}

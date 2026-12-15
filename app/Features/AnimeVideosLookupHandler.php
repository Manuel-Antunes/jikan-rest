<?php

namespace App\Features;

use App\Dto\AnimeVideosLookupCommand;
use App\Http\Resources\V4\AnimeVideosResource;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Anime\AnimeVideosRequest;

/**
 * @extends DocumentLookupHandler<AnimeVideosLookupCommand, JsonResponse>
 */
final class AnimeVideosLookupHandler extends DocumentLookupHandler
{
    protected function resource(JikanApiModel $results): JsonResource
    {
        return new AnimeVideosResource(
            $results
        );
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return AnimeVideosLookupCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');

        return CachedDocument::resolve(
            'anime_videos',
            CachedDocument::key('anime', $id, 'videos'),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getAnimeVideos(new AnimeVideosRequest($id))
        );
    }
}

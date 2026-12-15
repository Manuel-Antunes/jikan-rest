<?php

namespace App\Features;

use App\Dto\MangaRecommendationsLookupCommand;
use App\Http\Resources\V4\RecommendationsResource;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Manga\MangaRecommendationsRequest;

/**
 * @extends DocumentLookupHandler<MangaRecommendationsLookupCommand, JsonResponse>
 */
final class MangaRecommendationsLookupHandler extends DocumentLookupHandler
{
    public function requestClass(): string
    {
        return MangaRecommendationsLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new RecommendationsResource($results);
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');

        return CachedDocument::resolve(
            'manga_recommendations',
            CachedDocument::key('manga', $id, 'recommendations'),
            fn (MalClient $jikan, ?int $page = null) => collect(
                ['recommendations' => $jikan->getMangaRecommendations(new MangaRecommendationsRequest($id))]
            )
        );
    }
}

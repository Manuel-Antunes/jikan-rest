<?php

namespace App\Features;

use App\Dto\AnimeRecommendationsLookupCommand;
use App\Http\Resources\V4\RecommendationsResource;
use App\Models\JikanApiModel;
use App\Support\AnimeDocuments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * @extends DocumentLookupHandler<AnimeRecommendationsLookupCommand, JsonResponse>
 */
final class AnimeRecommendationsLookupHandler extends DocumentLookupHandler
{
    protected function resource(JikanApiModel $results): JsonResource
    {
        return new RecommendationsResource(
            $results
        );
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return AnimeRecommendationsLookupCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');

        return AnimeDocuments::part('recommendations', (int) $id);
    }
}

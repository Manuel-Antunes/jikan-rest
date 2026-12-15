<?php

namespace App\Features;

use App\Dto\AnimeEpisodeLookupCommand;
use App\Http\Resources\V4\AnimeEpisodeResource;
use App\Models\JikanApiModel;
use App\Support\AnimeDocuments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * @extends DocumentLookupHandler<AnimeEpisodeLookupCommand, JsonResponse>
 */
final class AnimeEpisodeLookupHandler extends DocumentLookupHandler
{
    protected function resource(JikanApiModel $results): JsonResource
    {
        return new AnimeEpisodeResource(
            $results
        );
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return AnimeEpisodeLookupCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');
        $episodeId = $requestParams->get('episodeId');

        return AnimeDocuments::episode((int) $id, (int) $episodeId);
    }
}

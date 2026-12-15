<?php

namespace App\Features;

use App\Dto\AnimeCharactersLookupCommand;
use App\Http\Resources\V4\AnimeCharactersResource;
use App\Models\JikanApiModel;
use App\Support\AnimeDocuments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * @extends DocumentLookupHandler<AnimeCharactersLookupCommand, JsonResponse>
 */
final class AnimeCharactersLookupHandler extends DocumentLookupHandler
{
    protected function resource(JikanApiModel $results): JsonResource
    {
        return new AnimeCharactersResource($results);
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return AnimeCharactersLookupCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');

        return AnimeDocuments::part('characters', (int) $id);
    }
}

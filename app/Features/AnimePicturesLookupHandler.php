<?php

namespace App\Features;

use App\Dto\AnimePicturesLookupCommand;
use App\Http\Resources\V4\PicturesResource;
use App\Models\JikanApiModel;
use App\Support\AnimeDocuments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * @extends DocumentLookupHandler<AnimePicturesLookupCommand, JsonResponse>
 */
final class AnimePicturesLookupHandler extends DocumentLookupHandler
{
    protected function resource(JikanApiModel $results): JsonResource
    {
        return new PicturesResource(
            $results
        );
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return AnimePicturesLookupCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');

        return AnimeDocuments::part('pictures', (int) $id);
    }
}

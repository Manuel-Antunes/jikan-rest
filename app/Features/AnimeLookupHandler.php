<?php

namespace App\Features;

use App\Dto\AnimeLookupCommand;
use App\Http\Resources\V4\AnimeResource;
use App\Models\Anime;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<AnimeLookupCommand, JsonResponse>
 */
final class AnimeLookupHandler extends ItemLookupHandler
{
    protected string $model = Anime::class;

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new AnimeResource($results);
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return AnimeLookupCommand::class;
    }
}

<?php

namespace App\Features;

use App\Dto\AnimeFullLookupCommand;
use App\Http\Resources\V4\AnimeFullResource;
use App\Models\Anime;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<AnimeFullLookupCommand, JsonResponse>
 */
final class AnimeFullLookupHandler extends ItemLookupHandler
{
    protected string $model = Anime::class;

    public function requestClass(): string
    {
        return AnimeFullLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new AnimeFullResource($results);
    }
}

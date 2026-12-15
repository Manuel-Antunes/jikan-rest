<?php

namespace App\Features;

use App\Dto\AnimeRelationsLookupCommand;
use App\Http\Resources\V4\AnimeRelationsResource;
use App\Models\Anime;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<AnimeRelationsLookupCommand, JsonResponse>
 */
final class AnimeRelationsLookupHandler extends ItemLookupHandler
{
    protected string $model = Anime::class;

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new AnimeRelationsResource(
            $results
        );
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return AnimeRelationsLookupCommand::class;
    }
}

<?php

namespace App\Features;

use App\Dto\AnimeExternalLookupCommand;
use App\Http\Resources\V4\ExternalLinksResource;
use App\Models\Anime;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<AnimeExternalLookupCommand, JsonResponse>
 */
final class AnimeExternalLookupHandler extends ItemLookupHandler
{
    protected string $model = Anime::class;

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new ExternalLinksResource(
            $results
        );
    }

    public function requestClass(): string
    {
        return AnimeExternalLookupCommand::class;
    }
}

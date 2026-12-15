<?php

namespace App\Features;

use App\Dto\MangaExternalLookupCommand;
use App\Http\Resources\V4\ExternalLinksResource;
use App\Models\JikanApiModel;
use App\Models\Manga;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<MangaExternalLookupCommand, JsonResponse>
 */
final class MangaExternalLookupHandler extends ItemLookupHandler
{
    protected string $model = Manga::class;

    public function requestClass(): string
    {
        return MangaExternalLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new ExternalLinksResource($results);
    }
}

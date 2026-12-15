<?php

namespace App\Features;

use App\Dto\MangaFullLookupCommand;
use App\Http\Resources\V4\MangaFullResource;
use App\Models\JikanApiModel;
use App\Models\Manga;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<MangaFullLookupCommand, JsonResponse>
 */
final class MangaFullLookupHandler extends ItemLookupHandler
{
    protected string $model = Manga::class;

    public function requestClass(): string
    {
        return MangaFullLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new MangaFullResource($results);
    }
}

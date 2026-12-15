<?php

namespace App\Features;

use App\Dto\MangaRelationsLookupCommand;
use App\Http\Resources\V4\MangaRelationsResource;
use App\Models\JikanApiModel;
use App\Models\Manga;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<MangaRelationsLookupCommand, JsonResponse>
 */
final class MangaRelationsLookupHandler extends ItemLookupHandler
{
    protected string $model = Manga::class;

    public function requestClass(): string
    {
        return MangaRelationsLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new MangaRelationsResource($results);
    }
}

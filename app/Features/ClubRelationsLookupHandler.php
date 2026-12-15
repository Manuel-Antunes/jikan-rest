<?php

namespace App\Features;

use App\Dto\ClubRelationLookupCommand;
use App\Http\Resources\V4\ClubRelationsResource;
use App\Models\Club;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<ClubRelationLookupCommand, JsonResponse>
 */
final class ClubRelationsLookupHandler extends ItemLookupHandler
{
    protected string $model = Club::class;

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new ClubRelationsResource($results);
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return ClubRelationLookupCommand::class;
    }
}

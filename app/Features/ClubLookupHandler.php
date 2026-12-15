<?php

namespace App\Features;

use App\Dto\ClubLookupCommand;
use App\Http\Resources\V4\ClubResource;
use App\Models\Club;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<ClubLookupCommand, JsonResponse>
 */
final class ClubLookupHandler extends ItemLookupHandler
{
    protected string $model = Club::class;

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new ClubResource($results);
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return ClubLookupCommand::class;
    }
}

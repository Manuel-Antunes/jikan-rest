<?php

namespace App\Features;

use App\Dto\ClubStaffLookupCommand;
use App\Http\Resources\V4\ClubStaffResource;
use App\Models\Club;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<ClubStaffLookupCommand, JsonResponse>
 */
final class ClubStaffLookupHandler extends ItemLookupHandler
{
    protected string $model = Club::class;

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new ClubStaffResource($results);
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return ClubStaffLookupCommand::class;
    }
}

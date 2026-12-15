<?php

namespace App\Features;

use App\Dto\UserStatisticsLookupCommand;
use App\Http\Resources\V4\ProfileStatisticsResource;
use App\Models\JikanApiModel;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends UserLookupHandler<UserStatisticsLookupCommand>
 */
final class UserStatisticsLookupHandler extends UserLookupHandler
{
    public function requestClass(): string
    {
        return UserStatisticsLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new ProfileStatisticsResource($results);
    }
}

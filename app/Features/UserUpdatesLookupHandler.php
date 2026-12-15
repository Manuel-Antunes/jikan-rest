<?php

namespace App\Features;

use App\Dto\UserUpdatesLookupCommand;
use App\Http\Resources\V4\ProfileLastUpdatesResource;
use App\Models\JikanApiModel;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends UserLookupHandler<UserUpdatesLookupCommand>
 */
final class UserUpdatesLookupHandler extends UserLookupHandler
{
    public function requestClass(): string
    {
        return UserUpdatesLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new ProfileLastUpdatesResource($results);
    }
}

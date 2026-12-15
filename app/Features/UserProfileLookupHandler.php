<?php

namespace App\Features;

use App\Dto\UserProfileLookupCommand;
use App\Http\Resources\V4\ProfileResource;
use App\Models\JikanApiModel;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends UserLookupHandler<UserProfileLookupCommand>
 */
final class UserProfileLookupHandler extends UserLookupHandler
{
    public function requestClass(): string
    {
        return UserProfileLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new ProfileResource($results);
    }
}

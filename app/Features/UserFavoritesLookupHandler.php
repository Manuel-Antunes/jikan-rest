<?php

namespace App\Features;

use App\Dto\UserFavoritesLookupCommand;
use App\Http\Resources\V4\ProfileFavoritesResource;
use App\Models\JikanApiModel;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends UserLookupHandler<UserFavoritesLookupCommand>
 */
final class UserFavoritesLookupHandler extends UserLookupHandler
{
    public function requestClass(): string
    {
        return UserFavoritesLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new ProfileFavoritesResource($results);
    }
}

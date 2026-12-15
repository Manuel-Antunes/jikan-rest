<?php

namespace App\Features;

use App\Dto\UserAboutLookupCommand;
use App\Http\Resources\V4\ProfileAboutResource;
use App\Models\JikanApiModel;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends UserLookupHandler<UserAboutLookupCommand>
 */
final class UserAboutLookupHandler extends UserLookupHandler
{
    public function requestClass(): string
    {
        return UserAboutLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new ProfileAboutResource($results);
    }
}

<?php

namespace App\Features;

use App\Dto\CharacterLookupCommand;
use App\Http\Resources\V4\CharacterResource;
use App\Models\Character;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<CharacterLookupCommand, JsonResponse>
 */
final class CharacterLookupHandler extends ItemLookupHandler
{
    protected string $model = Character::class;

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new CharacterResource($results);
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return CharacterLookupCommand::class;
    }
}

<?php

namespace App\Features;

use App\Dto\QueryRandomCharacterCommand;
use App\Http\Resources\V4\CharacterResource;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * @extends QueryRandomItemHandler<QueryRandomCharacterCommand, CharacterResource>
 */
final class QueryRandomCharacterHandler extends QueryRandomItemHandler
{
    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return QueryRandomCharacterCommand::class;
    }

    protected function resource(Collection $results): JsonResource
    {
        return new CharacterResource($results->first());
    }
}

<?php

namespace App\Features;

use App\Dto\CharacterAnimeLookupCommand;
use App\Http\Resources\V4\CharacterAnimeCollection;
use App\Models\Character;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<CharacterAnimeLookupCommand, JsonResponse>
 */
final class CharacterAnimeLookupHandler extends ItemLookupHandler
{
    protected string $model = Character::class;

    protected function resource(JikanApiModel $results): JsonResource
    {
        /** @noinspection PhpUndefinedMethodInspection */
        return new CharacterAnimeCollection(
            $results['animeography']
        );
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return CharacterAnimeLookupCommand::class;
    }
}

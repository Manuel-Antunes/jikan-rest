<?php

namespace App\Features;

use App\Dto\CharacterVoicesLookupCommand;
use App\Http\Resources\V4\CharacterSeiyuuCollection;
use App\Models\Character;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<CharacterVoicesLookupCommand, JsonResponse>
 */
final class CharacterVoicesLookupHandler extends ItemLookupHandler
{
    protected string $model = Character::class;

    protected function resource(JikanApiModel $results): JsonResource
    {
        /** @noinspection PhpUndefinedMethodInspection */
        return new CharacterSeiyuuCollection(
            $results['voice_actors']
        );
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return CharacterVoicesLookupCommand::class;
    }
}

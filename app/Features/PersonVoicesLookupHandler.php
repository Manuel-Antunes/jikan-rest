<?php

namespace App\Features;

use App\Dto\PersonVoicesLookupCommand;
use App\Http\Resources\V4\PersonVoicesCollection;
use App\Models\JikanApiModel;
use App\Models\Person;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<PersonVoicesLookupCommand, JsonResponse>
 */
final class PersonVoicesLookupHandler extends ItemLookupHandler
{
    protected string $model = Person::class;

    public function requestClass(): string
    {
        return PersonVoicesLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new PersonVoicesCollection($results['voice_acting_roles']);
    }
}

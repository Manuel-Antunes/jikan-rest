<?php

namespace App\Features;

use App\Dto\PersonLookupCommand;
use App\Http\Resources\V4\PersonResource;
use App\Models\JikanApiModel;
use App\Models\Person;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<PersonLookupCommand, JsonResponse>
 */
final class PersonLookupHandler extends ItemLookupHandler
{
    protected string $model = Person::class;

    public function requestClass(): string
    {
        return PersonLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new PersonResource($results);
    }
}

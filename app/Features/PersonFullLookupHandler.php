<?php

namespace App\Features;

use App\Dto\PersonFullLookupCommand;
use App\Http\Resources\V4\PersonFullResource;
use App\Models\JikanApiModel;
use App\Models\Person;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<PersonFullLookupCommand, JsonResponse>
 */
final class PersonFullLookupHandler extends ItemLookupHandler
{
    protected string $model = Person::class;

    public function requestClass(): string
    {
        return PersonFullLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new PersonFullResource($results);
    }
}

<?php

namespace App\Features;

use App\Dto\PersonAnimeLookupCommand;
use App\Http\Resources\V4\PersonAnimeCollection;
use App\Models\JikanApiModel;
use App\Models\Person;
use Illuminate\Http\JsonResponse;

/**
 * @extends ItemLookupHandler<PersonAnimeLookupCommand, JsonResponse>
 */
final class PersonAnimeLookupHandler extends ItemLookupHandler
{
    protected string $model = Person::class;

    public function requestClass(): string
    {
        return PersonAnimeLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): PersonAnimeCollection
    {
        return new PersonAnimeCollection($results['anime_staff_positions']);
    }
}

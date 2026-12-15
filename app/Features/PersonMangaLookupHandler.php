<?php

namespace App\Features;

use App\Dto\PersonMangaLookupCommand;
use App\Http\Resources\V4\PersonMangaCollection;
use App\Models\JikanApiModel;
use App\Models\Person;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<PersonMangaLookupCommand, JsonResponse>
 */
final class PersonMangaLookupHandler extends ItemLookupHandler
{
    protected string $model = Person::class;

    public function requestClass(): string
    {
        return PersonMangaLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new PersonMangaCollection($results['published_manga']);
    }
}

<?php

namespace App\Features;

use App\Dto\PersonPicturesLookupCommand;
use App\Http\Resources\V4\PicturesResource;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Person\PersonPicturesRequest;

/**
 * @extends DocumentLookupHandler<PersonPicturesLookupCommand, JsonResponse>
 */
final class PersonPicturesLookupHandler extends DocumentLookupHandler
{
    public function requestClass(): string
    {
        return PersonPicturesLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new PicturesResource($results);
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');

        return CachedDocument::resolve(
            'people_pictures',
            CachedDocument::key('people', $id, 'pictures'),
            fn (MalClient $jikan, ?int $page = null) => collect(
                ['pictures' => $jikan->getPersonPictures(new PersonPicturesRequest($id))]
            )
        );
    }
}

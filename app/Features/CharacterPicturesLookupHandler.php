<?php

namespace App\Features;

use App\Dto\CharacterPicturesLookupCommand;
use App\Http\Resources\V4\PicturesResource;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Character\CharacterPicturesRequest;

/**
 * @extends DocumentLookupHandler<CharacterPicturesLookupCommand, JsonResponse>
 */
final class CharacterPicturesLookupHandler extends DocumentLookupHandler
{
    protected function resource(JikanApiModel $results): JsonResource
    {
        return new PicturesResource($results);
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return CharacterPicturesLookupCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');

        return CachedDocument::resolve(
            'characters_pictures',
            CachedDocument::key('characters', $id, 'pictures'),
            fn (MalClient $jikan, ?int $page = null) => [
                'pictures' => $jikan->getCharacterPictures(new CharacterPicturesRequest($id)),
            ]
        );
    }
}

<?php

namespace App\Support;

use App\Models\CachedDocument;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Person\PersonPicturesRequest;

/** The pictures of a person as a CachedDocument: where they are stored, under which key and how they are fetched. REST and GraphQL share it. */
final class PersonDocuments
{
    public const PICTURES_COLLECTION = 'people_pictures';

    public static function picturesKey(int $id): string
    {
        return CachedDocument::key('people', $id, 'pictures');
    }

    /** @return \Closure(MalClient): mixed */
    public static function picturesRequest(int $id): \Closure
    {
        return fn (MalClient $jikan) => ['pictures' => $jikan->getPersonPictures(new PersonPicturesRequest($id))];
    }
}

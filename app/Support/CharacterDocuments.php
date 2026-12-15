<?php

namespace App\Support;

use App\Models\CachedDocument;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Character\CharacterPicturesRequest;

/** The pictures of a character as a CachedDocument: where they are stored, under which key and how they are fetched. REST and GraphQL share it. */
final class CharacterDocuments
{
    public const PICTURES_COLLECTION = 'characters_pictures';

    public static function picturesKey(int $id): string
    {
        return CachedDocument::key('characters', $id, 'pictures');
    }

    /** @return \Closure(MalClient): mixed */
    public static function picturesRequest(int $id): \Closure
    {
        return fn (MalClient $jikan) => ['pictures' => $jikan->getCharacterPictures(new CharacterPicturesRequest($id))];
    }
}

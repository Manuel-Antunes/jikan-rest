<?php

namespace App\GraphQL\Types\Magazine;

use App\GraphQL\Support\Feed;
use App\Models\Magazine;
use App\Models\Manga;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Magazine\MagazineRequest;

/** The mangas of a magazine, as the pages of MyAnimeList list them (100 a page); the local catalog when they cannot be read. */
final class Mangas
{
    public function __invoke(Magazine $root, array $args): array
    {
        $id = (int) $root->getAttribute('mal_id');

        return Feed::of(Manga::class, "manga:magazine:{$id}", fn (MalClient $jikan, int $page) => $jikan->getMagazine(new MagazineRequest($id, $page)), 100)
            ->connection($args, fn (int $offset, int $limit): Collection => Manga::query()
                ->where('serializations.mal_id', $id)->orderBy('members', 'desc')->skip($offset)->take($limit)->get());
    }
}

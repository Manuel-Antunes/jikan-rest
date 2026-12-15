<?php

namespace App\GraphQL\Types\Genre;

use App\GraphQL\Support\Feed;
use App\Models\Anime;
use App\Models\Manga;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Genre\AnimeGenreRequest;
use Jikan\Request\Genre\MangaGenreRequest;

/** The works of a genre, as the pages of MyAnimeList list them (100 a page); the local catalog when they cannot be read. */
final class Works
{
    /** @param  array{media: string, mal_id: int}  $root */
    public function __invoke(array $root, array $args): array
    {
        ['media' => $media, 'mal_id' => $id] = $root;
        [$model, $request] = $media === 'anime'
            ? [Anime::class, fn (MalClient $jikan, int $page) => $jikan->getAnimeGenre(new AnimeGenreRequest($id, $page))]
            : [Manga::class, fn (MalClient $jikan, int $page) => $jikan->getMangaGenre(new MangaGenreRequest($id, $page))];

        return Feed::of($model, "{$media}:genre:{$id}", $request, 100)
            ->connection($args, fn (int $offset, int $limit): Collection => $model::query() // @phpstan-ignore argument.type (the fallback answers the model of the media the feed was made for)
                ->where(fn ($query) => $query->where('genres.mal_id', $id)->orWhere('explicit_genres.mal_id', $id)->orWhere('themes.mal_id', $id)->orWhere('demographics.mal_id', $id))
                ->orderBy('members', 'desc')->skip($offset)->take($limit)->get());
    }
}

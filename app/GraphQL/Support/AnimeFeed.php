<?php

namespace App\GraphQL\Support;

use App\Models\Anime;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Search\AnimeSearchRequest;
use Jikan\Request\Top\TopAnimeRequest;

/** The top and the search of animes of MyAnimeList (D7), as feeds of animes. */
final class AnimeFeed
{
    /** @return Feed<Anime> */
    public static function top(): Feed
    {
        return Feed::of(Anime::class, 'anime:top', fn (MalClient $jikan, int $page) => $jikan->getTopAnime(new TopAnimeRequest($page)));
    }

    /** @return Feed<Anime> */
    public static function search(string $query): Feed
    {
        return Feed::search(Anime::class, 'anime', $query, fn (MalClient $jikan, int $page, string $query) => $jikan->getAnimeSearch(new AnimeSearchRequest($query, $page)));
    }
}

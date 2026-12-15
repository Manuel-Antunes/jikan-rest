<?php

namespace App\GraphQL\Support;

use App\Enums\AnimeRatingEnum;
use App\Enums\AnimeTypeEnum;
use App\Enums\MangaTypeEnum;
use App\Models\Anime;
use App\Models\Manga;
use Illuminate\Support\Collection;
use Jikan\Helper\Constants;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Top\TopAnimeRequest;
use Jikan\Request\Top\TopMangaRequest;

/**
 * `Query.topAnimes` and `Query.topMangas`: REST's `/top/anime` and `/top/manga` as a connection.
 *
 * Routing. MyAnimeList's top (a Feed of `catalog_feeds`, 50 per page) answers when the arguments given come to at most one
 * of MyAnimeList's top "types", which mixes what the schema calls `type` and `filter` (tv, movie, ova, special, ona, airing,
 * upcoming, bypopularity, favorite for animes; manga, novels, oneshots, doujin, manhwa, manhua, lightnovels, bypopularity,
 * favorite for mangas), and no `rating` or `sfw: true`. Otherwise (both `type` and `filter`, a type or filter MyAnimeList's
 * top has no page for, `rating`, `sfw`), or when MyAnimeList cannot serve the page, the local catalog answers as REST does:
 * best score first, or what the `filter` says.
 */
final class WorkTop
{
    private const ANIME_TYPE = ['TV' => Constants::TOP_TV, 'MOVIE' => Constants::TOP_MOVIE, 'OVA' => Constants::TOP_OVA, 'SPECIAL' => Constants::TOP_SPECIAL, 'ONA' => Constants::TOP_ONA];

    private const ANIME_FILTER = ['AIRING' => Constants::TOP_AIRING, 'UPCOMING' => Constants::TOP_UPCOMING, 'BY_POPULARITY' => Constants::TOP_BY_POPULARITY, 'FAVORITE' => Constants::TOP_BY_FAVORITES];

    private const MANGA_TYPE = ['MANGA' => Constants::TOP_MANGA, 'NOVEL' => Constants::TOP_NOVEL, 'LIGHTNOVEL' => Constants::TOP_LIGHTNOVELS, 'ONESHOT' => Constants::TOP_ONE_SHOT, 'DOUJIN' => Constants::TOP_DOUJINSHI, 'MANHWA' => Constants::TOP_MANHWA, 'MANHUA' => Constants::TOP_MANHUA];

    private const MANGA_FILTER = ['BY_POPULARITY' => Constants::TOP_BY_POPULARITY, 'FAVORITE' => Constants::TOP_BY_FAVORITES];

    /**
     * @param  'anime'|'manga'  $media
     * @param  array<string, mixed>  $args
     */
    public static function connection(string $media, array $args): array
    {
        $anime = $media === 'anime';
        $model = $anime ? Anime::class : Manga::class;
        [$types, $filters] = $anime ? [self::ANIME_TYPE, self::ANIME_FILTER] : [self::MANGA_TYPE, self::MANGA_FILTER];

        $given = array_filter([$types[$args['type'] ?? ''] ?? null, $filters[$args['filter'] ?? ''] ?? null]);
        $expressible = isset($args['type']) + isset($args['filter']) === count($given) && count($given) <= 1
            && ! isset($args['rating']) && ($args['sfw'] ?? false) !== true;
        $malType = $expressible ? array_values($given)[0] ?? null : null;

        $feed = Feed::of(
            $model,
            $expressible ? "{$media}:top".($malType === null ? '' : ":{$malType}") : "{$media}:top:local",
            $expressible ? fn (MalClient $jikan, int $page): object => $anime
                ? $jikan->getTopAnime(new TopAnimeRequest($page, $malType))
                : $jikan->getTopManga(new TopMangaRequest($page, $malType)) : null,
        );

        return $feed->connection($args, fn (int $offset, int $limit): Collection => self::local($anime, $args, $offset, $limit));
    }

    /** @param  array<string, mixed>  $args */
    private static function local(bool $anime, array $args, int $offset, int $limit): Collection
    {
        $filter = $args['filter'] ?? null;
        $query = $anime
            ? match ($filter) {
                'AIRING' => Anime::query()->topAiring(),
                'UPCOMING' => Anime::query()->topUpcoming(),
                'BY_POPULARITY' => Anime::query()->orderByPopularity(),
                'FAVORITE' => Anime::query()->orderByFavoriteCount(),
                default => Anime::query()->orderByScore(),
            }
        : match ($filter) {
            'PUBLISHING' => Manga::query()->topPublishing(),
            'UPCOMING' => Manga::query()->topUpcoming(),
            'BY_POPULARITY' => Manga::query()->orderByPopularity(),
            'FAVORITE' => Manga::query()->orderByFavoriteCount(),
            default => Manga::query()->orderByScore(),
        };

        $params = collect([
            'type' => isset($args['type']) ? ($anime ? AnimeTypeEnum::class : MangaTypeEnum::class)::make(strtolower($args['type'])) : null,
            'rating' => isset($args['rating']) ? AnimeRatingEnum::make(strtolower($args['rating'])) : null,
            'sfw' => (bool) ($args['sfw'] ?? false),
        ])->filter(fn (mixed $value): bool => $value !== null);

        // mal_id breaks ties so that the pages do not overlap
        return $query->filter($params)->orderBy('mal_id')->skip($offset)->take($limit)->get();
    }
}

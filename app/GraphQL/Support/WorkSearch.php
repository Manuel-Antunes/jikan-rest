<?php

namespace App\GraphQL\Support;

use App\Enums\AnimeOrderByEnum;
use App\Enums\AnimeRatingEnum;
use App\Enums\AnimeStatusEnum;
use App\Enums\AnimeTypeEnum;
use App\Enums\MangaOrderByEnum;
use App\Enums\MangaStatusEnum;
use App\Enums\MangaTypeEnum;
use App\Models\Anime;
use App\Models\Manga;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Jikan\Helper\Constants;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Search\AnimeSearchRequest;
use Jikan\Request\Search\MangaSearchRequest;

/**
 * `Query.animes` and `Query.mangas`: the REST `GET /anime` and `GET /manga`, as a connection.
 *
 * Routing. MyAnimeList's advanced search answers (a Feed of `catalog_feeds`, 50 per page, in MyAnimeList's order) when
 * EVERY argument given has a counterpart in it: query (3 characters or more), letter, type, score, status, rating,
 * producers/magazines (at most one), start/end date, genres or genresExclude (not both: MyAnimeList takes one list and a
 * flag), orderBy (id, title, dates, episodes/chapters/volumes, score, members) with sort. Everything else, that is
 * minScore, maxScore, `sfw: true`, `unapproved: true`, an orderBy MyAnimeList cannot sort by, two producers or magazines,
 * genres together with genresExclude, or a query of 1 or 2 characters, is answered by the local catalog with the REST
 * semantics (SearchRequestHandler): the search engine when there is a query, the stored documents with `filter()`
 * otherwise. So is a page MyAnimeList cannot serve (failover, unavailable). The two sources order differently: a cursor
 * of one is not a position in the other. `sfw: false` and `unapproved: false` are what REST does by default: they are not
 * "given". `sort` without `orderBy` is ignored.
 */
final class WorkSearch
{
    /** GraphQL enum value => what MyAnimeList's advanced search calls it, per media. */
    private const TABLES = [
        'anime' => [
            'TYPE' => ['TV' => Constants::SEARCH_ANIME_TV, 'MOVIE' => Constants::SEARCH_ANIME_MOVIE, 'OVA' => Constants::SEARCH_ANIME_OVA, 'SPECIAL' => Constants::SEARCH_ANIME_SPECIAL, 'ONA' => Constants::SEARCH_ANIME_ONA, 'MUSIC' => Constants::SEARCH_ANIME_MUSIC, 'CM' => Constants::SEARCH_ANIME_CM, 'PV' => Constants::SEARCH_ANIME_PV, 'TV_SPECIAL' => Constants::SEARCH_ANIME_TV_SPECIAL],
            'STATUS' => ['AIRING' => Constants::SEARCH_ANIME_STATUS_AIRING, 'COMPLETE' => Constants::SEARCH_ANIME_STATUS_COMPLETED, 'UPCOMING' => Constants::SEARCH_ANIME_STATUS_TBA],
            'ORDER' => ['MAL_ID' => Constants::SEARCH_ANIME_ORDER_BY_ID, 'TITLE' => Constants::SEARCH_ANIME_ORDER_BY_TITLE, 'START_DATE' => Constants::SEARCH_ANIME_ORDER_BY_START_DATE, 'END_DATE' => Constants::SEARCH_ANIME_ORDER_BY_END_DATE, 'EPISODES' => Constants::SEARCH_ANIME_ORDER_BY_EPISODES, 'SCORE' => Constants::SEARCH_ANIME_ORDER_BY_SCORE, 'MEMBERS' => Constants::SEARCH_ANIME_ORDER_BY_MEMBERS],
        ],
        'manga' => [
            'TYPE' => ['MANGA' => Constants::SEARCH_MANGA_MANGA, 'NOVEL' => Constants::SEARCH_MANGA_NOVEL, 'LIGHTNOVEL' => Constants::SEARCH_MANGA_LIGHT_NOVEL, 'ONESHOT' => Constants::SEARCH_MANGA_ONESHOT, 'DOUJIN' => Constants::SEARCH_MANGA_DOUJIN, 'MANHWA' => Constants::SEARCH_MANGA_MANHWA, 'MANHUA' => Constants::SEARCH_MANGA_MANHUA],
            'STATUS' => ['PUBLISHING' => Constants::SEARCH_MANGA_STATUS_PUBLISHING, 'COMPLETE' => Constants::SEARCH_MANGA_STATUS_COMPLETED, 'HIATUS' => Constants::SEARCH_MANGA_STATUS_ON_HIATUS, 'DISCONTINUED' => Constants::SEARCH_MANGA_STATUS_DISCONTINUED, 'UPCOMING' => Constants::SEARCH_MANGA_STATUS_TBP],
            'ORDER' => ['MAL_ID' => Constants::SEARCH_MANGA_ORDER_BY_ID, 'TITLE' => Constants::SEARCH_MANGA_ORDER_BY_TITLE, 'START_DATE' => Constants::SEARCH_MANGA_ORDER_BY_START_DATE, 'END_DATE' => Constants::SEARCH_MANGA_ORDER_BY_END_DATE, 'CHAPTERS' => Constants::SEARCH_MANGA_ORDER_BY_CHAPTERS, 'VOLUMES' => Constants::SEARCH_MANGA_ORDER_BY_VOLUMES, 'SCORE' => Constants::SEARCH_MANGA_ORDER_BY_SCORE, 'MEMBERS' => Constants::SEARCH_MANGA_ORDER_BY_MEMBERS],
        ],
    ];

    private const ANIME_RATING = ['G' => Constants::SEARCH_ANIME_RATING_G, 'PG' => Constants::SEARCH_ANIME_RATING_PG, 'PG13' => Constants::SEARCH_ANIME_RATING_PG13, 'R17' => Constants::SEARCH_ANIME_RATING_R17, 'R' => Constants::SEARCH_ANIME_RATING_R, 'RX' => Constants::SEARCH_ANIME_RATING_RX];

    /**
     * @param  'anime'|'manga'  $media
     * @param  array<string, mixed>  $args
     */
    public static function connection(string $media, array $args): array
    {
        self::validate($args);
        $params = self::restParams($media, $args);
        $model = $media === 'anime' ? Anime::class : Manga::class;
        [$key, $request] = self::myAnimeList($media, $args) ?? [$media.':search:local', null];

        return Feed::of($model, $key, $request)->connection($args, fn (int $offset, int $limit): Collection => self::local($model, $params, $offset, $limit));
    }

    /**
     * @param  array<string, mixed>  $args
     * @return ?array{string, \Closure(MalClient, int): object} the key of the feed and what asks MyAnimeList for a page, null when it cannot answer
     */
    private static function myAnimeList(string $media, array $args): ?array
    {
        $anime = $media === 'anime';
        $table = fn (string $name): array => self::TABLES[$media][$name];
        $query = mb_strtolower(preg_replace('/\s+/', ' ', trim((string) ($args['query'] ?? ''))));
        $companies = $args[$anime ? 'producers' : 'magazines'] ?? [];
        $order = $args['orderBy'] ?? null;

        $expressible = ! isset($args['minScore']) && ! isset($args['maxScore'])
            && ($args['sfw'] ?? false) !== true && ($args['unapproved'] ?? false) !== true
            && ! ($query !== '' && mb_strlen($query) < 3)
            && count($companies) <= 1
            && ! (($args['genres'] ?? []) !== [] && ($args['genresExclude'] ?? []) !== [])
            && ($order === null || isset($table('ORDER')[$order]));
        if (! $expressible) {
            return null;
        }

        $genres = ($args['genres'] ?? []) ?: ($args['genresExclude'] ?? []);
        sort($genres);
        $search = array_filter([
            'q' => $query,
            'letter' => $args['letter'] ?? null,
            'type' => isset($args['type']) ? $table('TYPE')[$args['type']] : null,
            'score' => $args['score'] ?? null,
            'status' => isset($args['status']) ? $table('STATUS')[$args['status']] : null,
            'rated' => $anime && isset($args['rating']) ? self::ANIME_RATING[$args['rating']] : null,
            'company' => $companies[0] ?? null,
            'from' => isset($args['startDate']) ? $args['startDate']->format('Y-m-d') : null,
            'to' => isset($args['endDate']) ? $args['endDate']->format('Y-m-d') : null,
            'genres' => $genres,
            'exclude' => ($args['genresExclude'] ?? []) !== [],
            'order' => $order === null ? null : $table('ORDER')[$order],
            'sort' => $order === null ? null : (int) (($args['sort'] ?? 'ASC') === 'DESC'), // Constants::SEARCH_SORT_*
        ], fn (mixed $value): bool => $value !== null && $value !== '' && $value !== [] && $value !== false);
        ksort($search);

        // a text alone is the key AnimeFeed::search() uses
        $key = "{$media}:search:".sha1($search === ['q' => $query] ? $query : json_encode($search));

        return [$key, fn (MalClient $jikan, int $page): object => $anime
            ? $jikan->getAnimeSearch(self::animeRequest($search, $page))
            : $jikan->getMangaSearch(self::mangaRequest($search, $page))];
    }

    /** @param  array<string, mixed>  $search */
    private static function animeRequest(array $search, int $page): AnimeSearchRequest
    {
        $request = new AnimeSearchRequest($search['q'] ?? null, $page);
        isset($search['letter']) && $request->setStartsWithChar($search['letter']);
        isset($search['type']) && $request->setType((string) $search['type']);
        isset($search['score']) && $request->setScore((float) $search['score']);
        isset($search['status']) && $request->setStatus($search['status']);
        isset($search['rated']) && $request->setRated($search['rated']);
        isset($search['company']) && $request->setProducer($search['company']);
        isset($search['from']) && $request->setStartDate(...self::dayMonthYear($search['from']));
        isset($search['to']) && $request->setEndDate(...self::dayMonthYear($search['to']));
        isset($search['genres']) && $request->setGenre(...$search['genres'])->setGenreExclude($search['exclude'] ?? false);
        isset($search['order']) && $request->setOrderBy($search['order'])->setSort($search['sort']);

        return $request;
    }

    /** @param  array<string, mixed>  $search */
    private static function mangaRequest(array $search, int $page): MangaSearchRequest
    {
        $request = new MangaSearchRequest($search['q'] ?? null, $page);
        isset($search['letter']) && $request->setStartsWithChar($search['letter']);
        isset($search['type']) && $request->setType((string) $search['type']);
        isset($search['score']) && $request->setScore((float) $search['score']);
        isset($search['status']) && $request->setStatus($search['status']);
        isset($search['company']) && $request->setMagazine($search['company']);
        isset($search['from']) && $request->setStartDate(...self::dayMonthYear($search['from']));
        isset($search['to']) && $request->setEndDate(...self::dayMonthYear($search['to']));
        isset($search['genres']) && $request->setGenre(...$search['genres'])->setGenreExclude($search['exclude'] ?? false);
        isset($search['order']) && $request->setOrderBy($search['order'])->setSort($search['sort']);

        return $request;
    }

    /** @return array{int, int, int} */
    private static function dayMonthYear(string $date): array
    {
        $date = CarbonImmutable::parse($date);

        return [$date->day, $date->month, $date->year];
    }

    /**
     * The REST parameters of the arguments (what the DTO hands `filter()` and the search engine).
     *
     * @param  array<string, mixed>  $args
     * @return Collection<string, mixed>
     */
    private static function restParams(string $media, array $args): Collection
    {
        $anime = $media === 'anime';
        [$type, $status, $order] = $anime ? [AnimeTypeEnum::class, AnimeStatusEnum::class, AnimeOrderByEnum::class] : [MangaTypeEnum::class, MangaStatusEnum::class, MangaOrderByEnum::class];
        $enum = fn (string $class, ?string $value) => $value === null ? null : $class::make(strtolower($value));
        $ids = fn (?array $ids): ?string => $ids === null || $ids === [] ? null : implode(',', $ids);
        $order = $enum($order, $args['orderBy'] ?? null);

        return collect([
            'q' => trim((string) ($args['query'] ?? '')),
            'letter' => $args['letter'] ?? null,
            'type' => $enum($type, $args['type'] ?? null),
            'status' => $enum($status, $args['status'] ?? null),
            'rating' => $anime ? $enum(AnimeRatingEnum::class, $args['rating'] ?? null) : null,
            'score' => $args['score'] ?? null,
            'min_score' => $args['minScore'] ?? null,
            'max_score' => $args['maxScore'] ?? null,
            'genres' => $ids($args['genres'] ?? null),
            'genres_exclude' => $ids($args['genresExclude'] ?? null),
            'producers' => $anime ? $ids($args['producers'] ?? null) : null,
            'magazines' => $anime ? null : $ids($args['magazines'] ?? null),
            'start_date' => $args['startDate'] ?? null,
            'end_date' => $args['endDate'] ?? null,
            'sfw' => (bool) ($args['sfw'] ?? false),
            'unapproved' => (bool) ($args['unapproved'] ?? false),
            'order_by' => $order?->label,
            'sort' => $order === null ? null : (($args['sort'] ?? 'ASC') === 'DESC' ? 'desc' : 'asc'),
        ])->filter(fn (mixed $value): bool => $value !== null && $value !== '');
    }

    /**
     * The local catalog as REST's SearchRequestHandler answers it. shortcut: the search engine has no offset here, so
     * it is asked for everything up to the page; upgrade when deep pages of a text search matter.
     *
     * @param  class-string<Anime|Manga>  $model
     * @param  Collection<string, mixed>  $params
     * @return Collection<int, Anime|Manga>
     */
    private static function local(string $model, Collection $params, int $offset, int $limit): Collection
    {
        if ($params->has('q')) {
            // @phpstan-ignore method.notFound (filter() is the scopeFilter of JikanApiModel)
            $search = $model::search($params->get('q'))->query(fn (Builder $query) => $query->filter($params->except(['order_by', 'sort'])));
            if ($params->has('order_by')) {
                $search->orderBy($params->get('order_by'), $params->get('sort'));
            }

            return $search->take($offset + $limit)->get()->slice($offset); // @phpstan-ignore return.type (a collection of the one model of the media)
        }

        // mal_id breaks ties so that the pages do not overlap
        return $model::query()->filter($params)->orderBy('mal_id')->skip($offset)->take($limit)->get(); // @phpstan-ignore return.type (idem)
    }

    /** What REST's DTOs validate that the schema cannot say. @param  array<string, mixed>  $args */
    private static function validate(array $args): void
    {
        $query = (string) ($args['query'] ?? '');
        $errors = array_filter([
            'query' => match (true) {
                mb_strlen($query) > 255 => 'The query may not be greater than 255 characters.',
                preg_match('/[\n\r\t\0]|\\\\n|%0A/', $query) === 1 => 'The query cannot contain any of the following characters: \n, \r, \t, \0, %0A',
                default => null,
            },
            'letter' => match (true) {
                isset($args['letter']) && preg_match('/^\p{L}$/u', $args['letter']) !== 1 => 'The letter must be a single letter.',
                isset($args['letter']) && $query !== '' => 'The letter cannot be used with a query.',
                default => null,
            },
            'score' => match (true) {
                isset($args['score']) && ($args['score'] < 1 || $args['score'] > 9.99) => 'The score must be between 1 and 9.99.',
                isset($args['score']) && (isset($args['minScore']) || isset($args['maxScore'])) => 'The score cannot be used with minScore or maxScore.',
                default => null,
            },
            'minScore' => match (true) {
                isset($args['minScore']) && ($args['minScore'] < 0 || $args['minScore'] > 10) => 'The minScore must be between 0 and 10.',
                isset($args['minScore'], $args['maxScore']) && $args['minScore'] > $args['maxScore'] => 'The minScore must be less than or equal to maxScore.',
                default => null,
            },
            'maxScore' => isset($args['maxScore']) && ($args['maxScore'] < 1 || $args['maxScore'] > 10) ? 'The maxScore must be between 1 and 10.' : null,
            'startDate' => isset($args['startDate'], $args['endDate']) && $args['startDate']->gt($args['endDate']) ? 'The startDate must be before or equal to endDate.' : null,
        ]);

        if ($errors !== []) {
            throw ValidationException::withMessages(array_map(fn (string $message): array => [$message], $errors));
        }
    }
}

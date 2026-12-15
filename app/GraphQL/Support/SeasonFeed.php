<?php

namespace App\GraphQL\Support;

use App\Enums\AnimeTypeEnum;
use App\Models\Anime;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Seasonal\SeasonalRequest;

/**
 * The animes of a season (`season`, `currentSeason`, `upcomingSeason`), as MyAnimeList's page of the season lists them.
 *
 * MyAnimeList's page has no type filter, no `sfw`, no `unapproved` and no `continuing` (those are Jikan's own notions,
 * kept on the stored documents), so a query that uses one reads the local catalog as `GET /seasons/...` does. The
 * local catalog is also the fallback when MyAnimeList cannot be read.
 */
final class SeasonFeed
{
    private const SEASONS = ['winter', 'spring', 'summer', 'fall'];

    /** The season Tokyo (where MyAnimeList lives) is in now, `$next` seasons ahead: [year, season]. */
    public static function ahead(int $next = 0): array
    {
        $now = Carbon::now('Asia/Tokyo');
        $index = intdiv($now->month - 1, 3) + $next;

        return [$now->year + intdiv($index, 4), self::SEASONS[$index % 4]];
    }

    /**
     * @param  string  $season  `winter`, `spring`, `summer` or `fall`
     * @param  array<string, mixed>  $args  `filter`, `sfw`, `unapproved`, `continuing`, `first`, `after`
     * @param  bool  $upcoming  the local catalog answers with the animes not yet aired (`GET /seasons/upcoming`) instead of the animes of the season
     */
    public static function connection(int $year, string $season, array $args, bool $upcoming = false): array
    {
        $type = isset($args['filter']) ? AnimeTypeEnum::from(strtolower($args['filter'])) : null;
        $filters = ['sfw' => (bool) ($args['sfw'] ?? false), 'unapproved' => (bool) ($args['unapproved'] ?? false)];
        $continuing = (bool) ($args['continuing'] ?? false);
        $mal = $type === null && ! in_array(true, [...$filters, $continuing], true);

        $first = array_search($season, self::SEASONS) * 3 + 1;
        $local = fn () => $upcoming
            ? Anime::query()->upcomingSeason($type)
            : Anime::query()->inSeason(Carbon::create($year, $first, 1, 0, 0, 0, 'UTC'), Carbon::create($year, $first + 2, 1, 0, 0, 0, 'UTC'), $type, ucfirst($season)." {$year}", $continuing);

        return Feed::of(Anime::class, "anime:season:{$year}:{$season}", $mal ? fn (MalClient $jikan) => $jikan->getSeasonal(new SeasonalRequest($year, $season)) : null, Feed::UNPAGED, 'anime')
            ->connection($args, fn (int $offset, int $limit): Collection => $local()->filter(collect($filters))->skip($offset)->take($limit)->get());
    }
}

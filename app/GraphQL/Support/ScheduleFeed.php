<?php

namespace App\GraphQL\Support;

use App\Enums\AnimeScheduleFilterEnum;
use App\Models\Anime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Jikan\Model\Seasonal\Seasonal;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Schedule\ScheduleRequest;

/**
 * The animes airing on a weekday (all of them without it), as MyAnimeList's schedule page lists them (one page, by day).
 *
 * The page has no `kids`, `sfw` or `unapproved` (Jikan's own notions, kept on the stored documents), so a query that
 * uses one reads the local catalog as `GET /schedules` does: the TV animes airing, by `broadcast`. The local catalog
 * is also the fallback when MyAnimeList cannot be read.
 */
final class ScheduleFeed
{
    private const DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday', 'other', 'unknown'];

    /** @param  array<string, mixed>  $args  `filter` (a `Weekday`), `kids`, `sfw`, `unapproved`, `first`, `after` */
    public static function connection(array $args): array
    {
        $day = isset($args['filter']) ? strtolower($args['filter']) : null;
        $kids = $args['kids'] ?? null;
        $filters = ['sfw' => (bool) ($args['sfw'] ?? false), 'unapproved' => (bool) ($args['unapproved'] ?? false), 'kids' => $kids];
        $mal = $kids === null && ! $filters['sfw'] && ! $filters['unapproved'];

        $request = $mal ? function (MalClient $jikan) use ($day) {
            $schedule = $jikan->getSchedule(new ScheduleRequest);
            $page = new Seasonal;
            // Feed reads one list of the page: the day asked, or the days one after the other
            $page->anime = array_merge(...array_map(fn (string $name): array => $schedule->{$name}, $day === null ? self::DAYS : [$day]));

            return $page;
        } : null;

        return Feed::of(Anime::class, 'anime:schedule:'.($day ?? 'all'), $request, Feed::UNPAGED, 'anime')
            ->connection($args, fn (int $offset, int $limit): Collection => self::local($day)
                ->filter(collect($filters))->skip($offset)->take($limit)->get());
    }

    /**
     * What `GET /schedules` lists, with its day read where the document keeps it: `currentlyAiring($filter)` compares
     * the whole `broadcast` (a `{day, time, timezone, string}` object) with the day, which never matches.
     */
    /** @return Builder<Anime> */
    private static function local(?string $day): Builder
    {
        $query = Anime::query()->currentlyAiring();
        if ($day === null) {
            return $query;
        }
        $filter = AnimeScheduleFilterEnum::from($day);

        return $filter->isWeekDay() ? $query->where('broadcast.day', 'like', "{$filter->label}%") : $query->where('broadcast.string', $filter->label);
    }
}

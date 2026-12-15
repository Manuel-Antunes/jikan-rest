<?php

namespace App\Models;

use App\Concerns\FilteredByLetter;
use App\Concerns\HasCrawlerSync;
use App\Concerns\Hydratable;
use App\Concerns\JikanSearchable;
use App\Concerns\MediaFilters;
use App\Contracts\HydratedModel;
use App\Enums\AnimeRatingEnum;
use App\Enums\AnimeScheduleFilterEnum;
use App\Enums\AnimeStatusEnum;
use App\Enums\AnimeTypeEnum;
use App\Http\HttpHelper;
use Carbon\CarbonImmutable;
use Database\Factories\AnimeFactory;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Jikan\Helper\Constants;
use Jikan\Jikan;
use Jikan\Request\Anime\AnimeRequest;
use Laravel\Scout\Builder;
use MongoDB\Model\BSONDocument;

class Anime extends JikanApiModel implements HydratedModel
{
    use HasCrawlerSync;
    use Hydratable;
    use JikanSearchable;

    /** GraphQL fields that need only the id. */
    public const BY_ID = ['id', 'malId', 'aid', 'characters', 'pictures', 'recommendations', 'episodeList', 'staff', 'statistics', 'moreInfo', 'reviews', 'news', 'forumTopics', 'userUpdates', 'videos'];

    /** Attributes a list page refreshes in a full document. */
    public const LIST_COUNTERS = ['score', 'rank', 'members'];

    /** GraphQL fields a MyAnimeList list page carries. */
    public const SUMMARY = ['id', 'malId', 'aid', 'url', 'title', 'images', 'imageUrl', 'mediaType', 'episodes', 'score', 'members', 'synopsis', 'startDate', 'endDate', 'year', 'airing'];

    use FilteredByLetter, HasFactory, MediaFilters;

    protected array $filters = [
        'order_by',
        'status',
        'type',
        'sort',
        'max_score',
        'min_score',
        'score',
        'rating',
        'start_date',
        'end_date',
        'producer',
        'producers',
        'letter',
        'genres',
        'genres_exclude',
        'sfw',
        'unapproved',
        'kids',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = ['season', 'year', 'themes'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'anime';

    /**
     * The attributes excluded from the model's JSON form.
     *
     * @var array
     */
    protected $hidden = [
        '_id',
        'premiered',
        'request_hash',
        'summary_only',
        'expiresAt',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->displayNameFieldName = 'title';
    }

    // season and year are calculated from "premiered", assigning them is a noop. A summary-only document (a list page)
    // has no "premiered": it falls back to the start date, which list items carry. A full document does not, so REST
    // keeps answering null for what MyAnimeList gives no season (movies...).
    protected function season(): Attribute
    {
        return Attribute::make(
            get: function ($value, array $attributes) {
                $premiered = self::premieredParts($attributes);
                if ($premiered !== null) {
                    return strtolower($premiered[0]);
                }
                $month = ($attributes['summary_only'] ?? false) === true ? data_get($attributes, 'aired.prop.from.month') : null;

                // MyAnimeList's seasons: winter starts in January
                return $month ? ['winter', 'spring', 'summer', 'fall'][intdiv((int) $month - 1, 3)] : null;
            },
            set: fn () => [],
        );
    }

    protected function year(): Attribute
    {
        return Attribute::make(
            get: function ($value, array $attributes) {
                $premiered = self::premieredParts($attributes);
                if ($premiered !== null) {
                    return (int) $premiered[1];
                }

                // REST keeps jikan's rule (no premiered, no year); GraphQL falls back to the start date (Types\Anime\Year)
                return null;
            },
            set: fn () => [],
        );
    }

    /** @return ?array{string, string} the season name and the year of "premiered" (`Spring 2024`), null when it has none */
    private static function premieredParts(array $attributes): ?array
    {
        $premiered = $attributes['premiered'] ?? null;
        if (empty($premiered) || ! is_string($premiered) || ! preg_match('~(Winter|Spring|Summer|Fall|)\s([\d+]{4})~', $premiered)) {
            return null;
        }

        return explode(' ', $premiered, 2);
    }

    protected function broadcast(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attributes) => array_key_exists('broadcast', $attributes)
                ? $this->adaptBroadcastValue($attributes['broadcast'])
                : [
                    'day' => null,
                    'time' => null,
                    'timezone' => null,
                    'string' => null,
                ],
            set: fn ($value) => ['broadcast' => $this->adaptBroadcastValue($value)],
        );
    }

    protected function themes(): Attribute
    {
        return Attribute::get(fn ($value, array $attributes) => array_key_exists('themes', $attributes) ? $attributes['themes'] : []);
    }

    /** @noinspection PhpUnused */
    public function filterByType(Builder|EloquentBuilder $query, AnimeTypeEnum $value): Builder|EloquentBuilder
    {
        return $query->where('type', $value->label);
    }

    /** @noinspection PhpUnused */
    public function filterByRating(Builder|EloquentBuilder $query, AnimeRatingEnum $value): Builder|EloquentBuilder
    {
        return $query->where('rating', $value->label);
    }

    /** @noinspection PhpUnused */
    public function filterByStartDate(Builder|EloquentBuilder $query, CarbonImmutable $value): Builder|EloquentBuilder
    {
        return $query
            ->where(
                'aired.from',
                '>=',
                $value
                    ->setTime(0, 0)
                    ->setTimezone(new \DateTimeZone('UTC'))
                    ->toAtomString()
            );
    }

    /** @noinspection PhpUnused */
    public function filterByEndDate(Builder|EloquentBuilder $query, CarbonImmutable $value): Builder|EloquentBuilder
    {
        return $query
            ->where(
                'aired.to',
                '<=',
                $value
                    ->setTime(0, 0)
                    ->setTimezone(new \DateTimeZone('UTC'))
                    ->toAtomString()
            );
    }

    public function filterByProducer(Builder|EloquentBuilder $query, string $value): Builder|EloquentBuilder
    {
        if (empty($value)) {
            return $query;
        }

        $producer = (int) $value;

        return $query->where(function (\MongoDB\Laravel\Eloquent\Builder $query) use ($producer) {
            return $query->where('producers.mal_id', $producer)
                ->orWhere('licensors.mal_id', $producer)
                ->orWhere('studios.mal_id', $producer);
        });
    }

    /** @noinspection PhpUnused */
    public function filterByProducers(Builder|EloquentBuilder $query, string $value): Builder|EloquentBuilder
    {
        if (empty($value)) {
            return $query;
        }

        /* @var \Illuminate\Support\Collection $producers */
        $producers = collect(explode(',', $value))->filter();

        return $query->where(function (\MongoDB\Laravel\Eloquent\Builder $query) use ($producers) {
            $firstProducer = (int) $producers->first();
            $query = $query->where('producers.mal_id', $firstProducer)
                ->orWhere('licensors.mal_id', $firstProducer)
                ->orWhere('studios.mal_id', $firstProducer);

            foreach ($producers->skip(1) as $producer) {
                $producer = (int) $producer;
                $query = $query->orWhere('producers.mal_id', $producer)
                    ->orWhere('licensors.mal_id', $producer)
                    ->orWhere('studios.mal_id', $producer);
            }

            return $query;
        });
    }

    /** @noinspection PhpUnused */
    public function scopeExceptItemsWithAdultRating(Builder|EloquentBuilder $query): Builder|EloquentBuilder
    {
        return $query
            ->where('demographics.mal_id', '!=', Constants::GENRE_ANIME_HENTAI)
            ->where('demographics.mal_id', '!=', Constants::GENRE_ANIME_EROTICA)
            ->where('rating', '!=', AnimeRatingEnum::rx()->label)
            ->where('genres.mal_id', '!=', Constants::GENRE_ANIME_HENTAI);
    }

    /** @noinspection PhpUnused */
    public function scopeExceptKidsItems(Builder|EloquentBuilder $query): Builder|EloquentBuilder
    {
        return $query
            ->where('demographics.mal_id', '!=', Constants::GENRE_ANIME_KIDS);
    }

    /** @noinspection PhpUnused */
    public function scopeOnlyKidsItems(Builder|EloquentBuilder $query): Builder|EloquentBuilder
    {
        return $query
            ->where('demographics.mal_id', Constants::GENRE_ANIME_KIDS);
    }

    /** @noinspection PhpUnused */
    public function scopeTopAiring(EloquentBuilder $query): EloquentBuilder
    {
        return $query
            ->orderByScore()
            ->where('airing', true);
    }

    /** @noinspection PhpUnused */
    public function scopeTopUpcoming(EloquentBuilder $query): EloquentBuilder
    {
        return $query
            ->orderByPopularity()
            ->where('status', AnimeStatusEnum::upcoming()->label);
    }

    /** @noinspection PhpUnused */
    public function scopeCurrentlyAiring(EloquentBuilder $query, ?AnimeScheduleFilterEnum $filter = null): EloquentBuilder
    {
        /*
         * all have status as currently airing
         * all have premiered, but they're not necessarily the current season or year
         * all have aired date, but they're not necessarily the current date/season
         */
        $query
            ->orderBy('members')
            ->where('type', AnimeTypeEnum::tv()->label)
            ->where('status', AnimeStatusEnum::airing()->label);

        if (! is_null($filter)) {
            if ($filter->isWeekDay()) {
                $query->where('broadcast', 'like', "{$filter->label}%");
            } else {
                $query->where('broadcast', $filter->label);
            }
        }

        return $query;
    }

    /** @noinspection PhpUnused */
    public function scopeInSeason(
        EloquentBuilder $query,
        Carbon $from,
        Carbon $to,
        ?AnimeTypeEnum $type = null,
        ?string $premiered = null,
        bool $includeContinuingItems = false
    ): EloquentBuilder {
        $airedFilter = ['aired.from' => [
            '$gte' => $from->toAtomString(),
            '$lte' => $to->modify('last day of this month')->toAtomString(),
        ]];

        $finalFilter = [];

        // if the premiered parameter for the filter is not null, look for those items which have a premiered attribute set,
        // and equals to the parameter value, OR look for those items which doesn't have premiered attribute set,
        // they don't have a garbled aired string and their aired.from date is within the from-to parameters range.
        // Additionally, we want to include all those items which are carry overs from previous seasons,
        // if the includeContinuingItems argument is set to true.
        if ($premiered !== null) {
            $finalFilter['$or'] = [
                ['premiered' => $premiered],
                [
                    'premiered' => null,
                    'aired.string' => [
                        '$nin' => ["{$from->year} to ?"],
                    ],
                    ...$airedFilter,
                ],
            ];
            if ($includeContinuingItems) {
                // these conditions will include "continuing" items from previous seasons
                // long running shows
                $finalFilter['$or'][] = [
                    'aired.from' => ['$lte' => $from->toAtomString()],
                    'aired.to' => null,
                    'episodes' => null,
                    'airing' => true,
                ];
                // We want to include those which are currently airing, and  their aired.to is past the date of the
                // current season start.
                $finalFilter['$or'][] = [
                    'aired.from' => ['$lte' => $from->toAtomString()],
                    'aired.to' => ['$gte' => $from->toAtomString()],
                    'airing' => true,
                ];
                // In many cases MAL doesn't show the date until an airing show is going to be aired. So we need to get
                // clever here.
                // We want to include those shows which have started in previous season only (not before) and it's going
                // to continue in the current season.
                $finalFilter['$or'][] = [
                    // note: this expression only works with mongodb version 5.0.0 or higher
                    '$expr' => [
                        '$and' => [
                            [
                                '$lte' => [
                                    [
                                        '$dateDiff' => [
                                            'startDate' => [
                                                '$dateFromString' => [
                                                    'dateString' => '$aired.from',
                                                ],
                                            ],
                                            'endDate' => $from,
                                            'unit' => 'month',
                                        ],
                                    ],
                                    3, // there are 3 months in a season, so anything that started in 3 months or less will be included
                                ],
                            ],
                            [
                                '$gt' => [
                                    [
                                        '$dateDiff' => [
                                            'startDate' => [
                                                '$dateFromString' => [
                                                    'dateString' => '$aired.from',
                                                ],
                                            ],
                                            'endDate' => $from,
                                            'unit' => 'month',
                                        ],
                                    ],
                                    0,
                                ],
                            ],
                        ],
                    ],
                    'aired.to' => null,
                    'episodes' => ['$gte' => 14],
                    'airing' => true,
                ];
            }
        } else {
            $finalFilter = array_merge($finalFilter, $airedFilter);
            $finalFilter['aired.string'] = [
                '$nin' => ["{$from->year} to ?"],
            ];
        }

        if (! is_null($type)) {
            $finalFilter['type'] = $type->label;
        }

        return $query
            ->whereRaw($finalFilter)
            ->orderBy('members', 'desc');
    }

    /** @noinspection PhpUnused */
    public function scopeUpcomingSeason(EloquentBuilder $query, ?AnimeTypeEnum $type = null): EloquentBuilder
    {
        $query->where('status', AnimeStatusEnum::upcoming()->label);

        if (! is_null($type)) {
            $query->where('type', $type->label);
        }

        return $query->orderBy('members', 'desc');
    }

    public static function scrape(int $id)
    {
        $data = app('JikanParser')->getAnime(new AnimeRequest($id));

        return HttpHelper::serializeEmptyObjectsControllerLevel(
            json_decode(
                app('SerializerV4')
                    ->serialize($data, 'json'),
                true
            )
        );
    }

    /** A card of a season, schedule, producer, genre or magazine page carries `airing_start` where a search item has `start_date`. */
    protected static function summaryFields(array $item): array
    {
        return [
            ...Arr::only($item, ['url', 'title', 'images', 'type', 'episodes', 'score', 'members', 'rank', 'synopsis', 'airing']),
            'aired' => self::listDateRange($item + ['start_date' => $item['airing_start'] ?? null]),
        ];
    }

    /**
     * Converts the model to an index-able data array.
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => (string) $this->mal_id,
            'mal_id' => (int) $this->mal_id,
            'start_date' => $this->convertToTimestamp($this->aired['from']),
            'end_date' => $this->convertToTimestamp($this->aired['to']),
            'title' => $this->title,
            'title_transformed' => $this->simplifyStringForSearch($this->title),
            'title_english' => $this->title_english ?? '',
            'title_english_transformed' => $this->simplifyStringForSearch($this->title_english),
            'title_japanese' => $this->title_japanese,
            'title_japanese_transformed' => $this->simplifyStringForSearch($this->title_japanese),
            'title_synonyms' => collect($this->titles ?? [])
                ->filter(fn ($v, $k) => ! in_array($v['type'], ['Default', 'English', 'Japanese']))
                ->pluck('title')
                ->values()
                ->all(),
            'type' => $this->type,
            'source' => $this->source,
            'episodes' => $this->episodes,
            'status' => $this->status,
            'airing' => $this->airing,
            'rating' => $this->rating,
            'score' => $this->score,
            'scored_by' => $this->scored_by,
            'rank' => $this->rank,
            'popularity' => $this->popularity,
            'members' => $this->members,
            'favorites' => $this->favorites,
            'synopsis' => $this->synopsis,
            'season' => $this->season,
            'year' => $this->year,
            'approved' => $this->approved ?? false,
            'producers' => $this->getMalIdsOfField($this->producers),
            'studios' => $this->getMalIdsOfField($this->studios),
            'licensors' => $this->getMalIdsOfField($this->licensors),
            'genres' => $this->getMalIdsOfField($this->genres),
            'explicit_genres' => $this->getMalIdsOfField($this->explicit_genres),
        ];
    }

    private function adaptBroadcastValue(array|string|null|BSONDocument $broadcast): array
    {
        $null_value = [
            'day' => null,
            'time' => null,
            'timezone' => null,
            'string' => null,
        ];
        if (is_null($broadcast)) {
            return $null_value;
        }

        if (is_array($broadcast)) {
            return $broadcast;
        }

        if ($broadcast instanceof BSONDocument) {
            return $broadcast->getArrayCopy();
        }

        if (! preg_match('~(.*) at (.*) \(~', $broadcast, $matches)) {
            return [
                'day' => null,
                'time' => null,
                'timezone' => null,
                'string' => $broadcast,
            ];
        }

        if (preg_match('~(.*) at (.*) \(~', $broadcast, $matches)) {
            return [
                'day' => $matches[1],
                'time' => $matches[2],
                'timezone' => 'Asia/Tokyo',
                'string' => $broadcast,
            ];
        }

        return $null_value;
    }

    protected static function newFactory()
    {
        return App::make(AnimeFactory::class);
    }
}

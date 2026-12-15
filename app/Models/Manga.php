<?php

namespace App\Models;

use App\Concerns\FilteredByLetter;
use App\Concerns\HasCrawlerSync;
use App\Concerns\Hydratable;
use App\Concerns\JikanSearchable;
use App\Concerns\MediaFilters;
use App\Contracts\HydratedModel;
use App\Enums\MangaStatusEnum;
use App\Enums\MangaTypeEnum;
use App\Http\HttpHelper;
use Carbon\CarbonImmutable;
use Database\Factories\MangaFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Jikan\Helper\Constants;
use Jikan\Request\Manga\MangaRequest;
use Laravel\Scout\Builder;

class Manga extends JikanApiModel implements HydratedModel
{
    use HasCrawlerSync;
    use Hydratable;
    use JikanSearchable;

    /** GraphQL fields that need only the id. */
    public const BY_ID = ['id', 'malId', 'characters', 'pictures', 'recommendations', 'statistics', 'moreInfo', 'reviews', 'news', 'forumTopics', 'userUpdates'];

    /** Attributes a list page refreshes in a full document. */
    public const LIST_COUNTERS = ['score', 'rank', 'members'];

    /** GraphQL fields a MyAnimeList list page carries. */
    public const SUMMARY = ['id', 'malId', 'url', 'title', 'images', 'imageUrl', 'mediaType', 'chapters', 'volumes', 'score', 'members', 'synopsis', 'startDate', 'endDate', 'publishing'];

    use FilteredByLetter, HasFactory, MediaFilters;

    protected array $filters = [
        'order_by',
        'status',
        'type',
        'sort',
        'max_score',
        'min_score',
        'score',
        'start_date',
        'end_date',
        'magazine',
        'magazines',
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
    protected $appends = ['themes'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'manga';

    /**
     * The attributes excluded from the model's JSON form.
     *
     * @var array
     */
    protected $hidden = [
        '_id',
        'expiresAt',
        'request_hash',
        'summary_only',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->displayNameFieldName = 'title';
    }

    /** @noinspection PhpUnused */
    public function filterByStartDate(Builder|\Illuminate\Database\Eloquent\Builder $query, CarbonImmutable $value): Builder|\Illuminate\Database\Eloquent\Builder
    {
        return $query
            ->where(
                'published.from',
                '>=',
                $value->setTime(0, 0)
                    ->setTimezone(new \DateTimeZone('UTC'))
                    ->toAtomString()
            );
    }

    /** @noinspection PhpUnused */
    public function filterByType(Builder|\Illuminate\Database\Eloquent\Builder $query, MangaTypeEnum $value): Builder|\Illuminate\Database\Eloquent\Builder
    {
        return $query->where('type', $value->label);
    }

    /** @noinspection PhpUnused */
    public function filterByEndDate(Builder|\Illuminate\Database\Eloquent\Builder $query, CarbonImmutable $value): Builder|\Illuminate\Database\Eloquent\Builder
    {
        return $query
            ->where(
                'published.to',
                '<=',
                $value->setTime(0, 0)
                    ->setTimezone(new \DateTimeZone('UTC'))
                    ->toAtomString()
            );
    }

    public function filterByMagazine(Builder|\Illuminate\Database\Eloquent\Builder $query, string $value): Builder|\Illuminate\Database\Eloquent\Builder
    {
        if (empty($value)) {
            return $query;
        }

        $magazine = (int) $value;

        return $query
            ->where('serializations.mal_id', $magazine);
    }

    /** @noinspection PhpUnused */
    public function filterByMagazines(Builder|\Illuminate\Database\Eloquent\Builder $query, string $value): Builder|\Illuminate\Database\Eloquent\Builder
    {
        if (empty($value)) {
            return $query;
        }

        /** @var Collection $magazines */
        $magazines = collect(explode(',', $value))->filter()->map(fn ($x) => (int) $x)->toArray();

        return $query->whereIn('serializations.mal_id', $magazines);
    }

    /** @noinspection PhpUnused */
    public function scopeExceptItemsWithAdultRating(Builder|\Illuminate\Database\Eloquent\Builder $query): Builder|\Illuminate\Database\Eloquent\Builder
    {
        return $query
            ->where('type', '!=', MangaTypeEnum::doujin()->label)
            ->where('demographics.mal_id', '!=', Constants::GENRE_MANGA_HENTAI)
            ->where('demographics.mal_id', '!=', Constants::GENRE_MANGA_EROTICA)
            ->where('genres.mal_id', '!=', Constants::GENRE_MANGA_HENTAI);
    }

    /** @noinspection PhpUnused */
    public function scopeExceptKidsItems(Builder|\Illuminate\Database\Eloquent\Builder $query): Builder|\Illuminate\Database\Eloquent\Builder
    {
        return $query
            ->where('demographics.mal_id', '!=', Constants::GENRE_MANGA_KIDS);
    }

    /** @noinspection PhpUnused */
    public function scopeOnlyKidsItems(Builder|\Illuminate\Database\Eloquent\Builder $query): Builder|\Illuminate\Database\Eloquent\Builder
    {
        return $query
            ->where('demographics.mal_id', Constants::GENRE_MANGA_KIDS);
    }

    /** @noinspection PhpUnused */
    public function scopeTopPublishing(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query
            ->orderByPopularity()
            ->where('publishing', true);
    }

    /** @noinspection PhpUnused */
    public function scopeTopUpcoming(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query
            ->orderByPopularity()
            ->where('status', MangaStatusEnum::upcoming()->label);
    }

    public static function scrape(int $id)
    {
        $data = app('JikanParser')->getManga(new MangaRequest($id));

        return HttpHelper::serializeEmptyObjectsControllerLevel(
            json_decode(
                app('SerializerV4')
                    ->serialize($data, 'json'),
                true
            )
        );
    }

    /** A card of a season, schedule, producer, genre or magazine page carries `publishing_start` where a search item has `start_date`. */
    protected static function summaryFields(array $item): array
    {
        return [
            ...Arr::only($item, ['url', 'title', 'images', 'type', 'chapters', 'volumes', 'score', 'members', 'rank', 'synopsis', 'publishing']),
            'published' => self::listDateRange($item + ['start_date' => $item['publishing_start'] ?? null]),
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
            'start_date' => $this->convertToTimestamp($this->published['from']),
            'end_date' => $this->convertToTimestamp($this->published['to']),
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
            'chapters' => $this->chapters,
            'volumes' => $this->volumes,
            'status' => $this->status,
            'publishing' => $this->publishing,
            'score' => $this->score,
            'scored_by' => $this->scored_by,
            'rank' => $this->rank,
            'popularity' => $this->popularity,
            'members' => $this->members,
            'favorites' => $this->favorites,
            'synopsis' => $this->synopsis,
            'approved' => $this->approved ?? false,
            'magazines' => $this->getMalIdsOfField($this->magazines),
            'genres' => $this->getMalIdsOfField($this->genres),
            'explicit_genres' => $this->getMalIdsOfField($this->explicit_genres),
        ];
    }

    /** @noinspection PhpUnused */
    protected function themes(): Attribute
    {
        return Attribute::get(fn ($value, array $attributes) => array_key_exists('themes', $attributes) ? $attributes['themes'] : []);
    }

    protected static function newFactory()
    {
        return App::make(MangaFactory::class);
    }
}

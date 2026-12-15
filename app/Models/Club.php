<?php

namespace App\Models;

use App\Concerns\FilteredByLetter;
use App\Concerns\HasCrawlerSync;
use App\Concerns\Hydratable;
use App\Concerns\JikanSearchable;
use App\Contracts\HydratedModel;
use App\Enums\ClubCategoryEnum;
use App\Enums\ClubTypeEnum;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Arr;
use Jikan\Request\Club\ClubRequest;
use Laravel\Scout\Builder;

/**
 * A club of MyAnimeList.
 *
 * @property int $mal_id
 * @property ?list<array<string, mixed>> $staff
 * @property ?list<array<string, mixed>> $anime
 * @property ?list<array<string, mixed>> $manga
 * @property ?list<array<string, mixed>> $characters
 */
class Club extends JikanApiModel implements HydratedModel
{
    use FilteredByLetter, HasFactory;
    use HasCrawlerSync;
    use Hydratable;
    use JikanSearchable;

    /** GraphQL fields that need only the id. */
    public const BY_ID = ['id', 'malId', 'members'];

    /** GraphQL fields every MyAnimeList list page of this model carries. */
    public const SUMMARY = ['id', 'malId', 'name', 'url'];

    /** Attributes a list page refreshes in a full document. */
    public const LIST_COUNTERS = [];

    protected array $filters = ['order_by', 'sort', 'letter', 'category', 'type'];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = ['images'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'clubs';

    /**
     * The attributes excluded from the model's JSON form.
     *
     * @var array
     */
    protected $hidden = [
        '_id',
        'summary_only',
        'request_hash',
        'expiresAt',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->displayNameFieldName = 'name';
    }

    /** @noinspection PhpUnused */
    public function filterByCategory(Builder|\Illuminate\Database\Eloquent\Builder $query, ClubCategoryEnum $value): Builder|\Illuminate\Database\Eloquent\Builder
    {
        return $query->where('category', $value->label);
    }

    /** @noinspection PhpUnused */
    public function filterByType(Builder|\Illuminate\Database\Eloquent\Builder $query, ClubTypeEnum $value): Builder|\Illuminate\Database\Eloquent\Builder
    {
        return $query->where('access', $value->label);
    }

    /** @noinspection PhpUnused */
    protected function images(): Attribute
    {
        return Attribute::get(fn ($value, array $attributes) => $attributes['images'] ?? null);
    }

    /** The clubs of a user: only the name and the page. */
    protected static function summaryFields(array $item): array
    {
        return Arr::only($item, ['name', 'url']);
    }

    public static function scrape(int $id)
    {
        $data = app('JikanParser')->getClub(new ClubRequest($id));

        return json_decode(
            app('SerializerV4')
                ->serialize($data, 'json'),
            true
        );
    }

    public function toSearchableArray(): array
    {
        return [
            'id' => (string) $this->mal_id,
            'mal_id' => (int) $this->mal_id,
            'name' => $this->name,
            'category' => $this->category,
            'created' => $this->convertToTimestamp($this->created),
            'access' => $this->type,
            'members' => $this->members,
        ];
    }
}

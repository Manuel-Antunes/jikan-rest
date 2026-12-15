<?php

namespace App\Models;

use App\Concerns\FilteredByLetter;
use App\Concerns\HasCrawlerSync;
use App\Concerns\Hydratable;
use App\Concerns\JikanSearchable;
use App\Contracts\HydratedModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Jikan\Request\Magazine\MagazineRequest;

/**
 * Class Magazine
 *
 * @property ?Carbon $createdAt
 * @property ?Carbon $modifiedAt
 * @property string $request_hash
 * @property bool $summary_only
 */
class Magazine extends JikanApiModel implements HydratedModel
{
    use FilteredByLetter, HasFactory;
    use HasCrawlerSync;
    use Hydratable;
    use JikanSearchable;

    /** GraphQL fields that need only the id (`mangas` pages MyAnimeList on its own, so the page of the magazine is not read first). */
    public const BY_ID = ['id', 'malId', 'mangas'];

    /** GraphQL fields the list of magazines carries. */
    public const SUMMARY = ['id', 'malId', 'name', 'url', 'mangaCount'];

    /** Attributes a list page refreshes in a full document. */
    public const LIST_COUNTERS = ['count'];

    protected array $filters = ['order_by', 'sort', 'letter'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'magazines';

    /**
     * The attributes excluded from the model's JSON form.
     *
     * @var array
     */
    protected $hidden = [
        '_id',
        'summary_only',
        'expiresAt',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->displayNameFieldName = 'name';
    }

    protected static function summaryFields(array $item): array
    {
        return Arr::only($item, ['name', 'url', 'count']);
    }

    /** The page of a magazine tells its name and url; the count of mangas only the list of magazines does. */
    public static function scrape(int $id): array
    {
        $data = app('SerializerV4')->toArray(app('JikanParser')->getMagazine(new MagazineRequest($id)));

        return Arr::only($data, ['name', 'url']);
    }

    public function toSearchableArray(): array
    {
        return [
            'id' => (string) $this->mal_id,
            'mal_id' => (int) $this->mal_id,
            'name' => $this->name,
            'count' => $this->count,
        ];
    }
}

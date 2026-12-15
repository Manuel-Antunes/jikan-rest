<?php

namespace App\Models;

use App\Concerns\FilteredByLetter;
use App\Concerns\HasCrawlerSync;
use App\Concerns\Hydratable;
use App\Concerns\JikanSearchable;
use App\Contracts\HydratedModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Arr;
use Jikan\Request\Producer\ProducerRequest;

class Producers extends JikanApiModel implements HydratedModel
{
    use FilteredByLetter, HasFactory;
    use HasCrawlerSync;
    use Hydratable;
    use JikanSearchable;

    /** GraphQL fields that need only the id (`animes` pages MyAnimeList on its own, so the page of the company is not read first). */
    public const BY_ID = ['id', 'malId', 'animes'];

    /** GraphQL fields every MyAnimeList list page of this model carries. */
    public const SUMMARY = ['id', 'malId', 'name', 'url', 'animeCount'];

    /** Attributes a list page refreshes in a full document. */
    public const LIST_COUNTERS = ['count'];

    protected array $filters = ['order_by', 'sort', 'letter'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'producers';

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
        $this->displayNameFieldName = 'titles.0.title';
    }

    /** The list of producers: `name` (the document keeps it beside `titles`), the page and how many animes. */
    protected static function summaryFields(array $item): array
    {
        return Arr::only($item, ['name', 'url', 'count']);
    }

    public static function scrape(int $id)
    {
        $data = app('JikanParser')->getProducer(new ProducerRequest($id));

        $data = json_decode(
            app('SerializerV4')
                ->serialize($data, 'json'),
            true
        );
        unset($data['results'], $data['has_next_page'], $data['last_visible_page']);

        return $data;
    }

    public function toSearchableArray(): array
    {
        $titles = ! is_null($this->titles) ? collect($this->titles)->map(fn ($x) => $x['title'])->toArray() : [''];

        return [
            'id' => (string) $this->mal_id,
            'mal_id' => (int) $this->mal_id,
            'url' => ! is_null($this->url) ? $this->url : '',
            'titles' => implode(', ', $titles),
            'established' => $this->convertToTimestamp($this->established),
            'favorites' => $this->favorites,
            'count' => $this->count,
        ];
    }
}

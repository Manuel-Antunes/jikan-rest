<?php

namespace App\Models;

use App\Concerns\FilteredByLetter;
use App\Concerns\HasCrawlerSync;
use App\Concerns\Hydratable;
use App\Concerns\JikanSearchable;
use App\Contracts\HydratedModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Jikan\Request\Character\CharacterRequest;

class Character extends JikanApiModel implements HydratedModel
{
    use FilteredByLetter, HasFactory;
    use HasCrawlerSync;
    use Hydratable;
    use JikanSearchable;

    /** GraphQL fields that need only the id: the gallery is a document of its own. The rest of the full page is in this document, so it hydrates. */
    public const BY_ID = ['id', 'malId', 'pictures'];

    /** GraphQL fields every MyAnimeList list page of this model carries. */
    public const SUMMARY = ['id', 'malId', 'name', 'url', 'images'];

    /** Attributes a list page refreshes in a full document. */
    public const LIST_COUNTERS = ['member_favorites'];

    protected array $filters = ['order_by', 'sort', 'letter'];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = ['images', 'favorites'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'characters';

    /**
     * The attributes excluded from the model's JSON form.
     *
     * @var array
     */
    protected $hidden = [
        '_id',
        'summary_only',
        'trailer_url',
        'premiered',
        'opening_themes',
        'ending_themes',
        'member_favorites',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->displayNameFieldName = 'name';
    }

    /** @noinspection PhpUnused */
    protected function favorites(): Attribute
    {
        return Attribute::get(fn ($value, array $attributes) => $attributes['member_favorites'] ?? null);
    }

    /** @noinspection PhpUnused */
    protected function images(): Attribute
    {
        return Attribute::get(fn ($value, array $attributes) => $attributes['images']);
    }

    /** The top and the search of characters: the top calls the name `title`, and has the favorites; the search has the nicknames. */
    protected static function summaryFields(array $item): array
    {
        return [
            'url' => $item['url'] ?? null,
            'images' => $item['images'] ?? null,
            'name' => $item['name'] ?? $item['title'] ?? null,
            'name_kanji' => $item['name_kanji'] ?? null,
            'nicknames' => $item['alternative_names'] ?? null,
            'member_favorites' => $item['favorites'] ?? null,
        ];
    }

    public static function scrape(int $id)
    {
        $data = app('JikanParser')->getCharacter(new CharacterRequest($id));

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
            'name_kanji' => $this->name_kanji,
            'member_favorites' => $this->member_favorites,
        ];
    }

    /** @noinspection PhpUnused */
    public function scopeTop(Builder $query): Builder
    {
        return $query->whereNotNull('member_favorites')
            ->where('member_favorites', '>', 0)
            ->orderBy('member_favorites', 'desc');
    }
}

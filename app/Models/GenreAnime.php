<?php

namespace App\Models;

use App\Concerns\HasGenreGroups;
use App\Concerns\JikanSearchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Jikan\Request\Genre\AnimeGenresRequest;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Class Magazine
 */
class GenreAnime extends JikanApiModel
{
    use HasFactory;
    use HasGenreGroups;
    use JikanSearchable;

    protected array $filters = [];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'genres_anime';

    protected static string $mediaType = 'anime';

    /**
     * The attributes excluded from the model's JSON form.
     *
     * @var array
     */
    protected $hidden = [
        '_id',
        'expiresAt',
    ];

    public static function scrape(): array
    {
        $data = app('JikanParser')->getAnimeGenres(new AnimeGenresRequest);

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
            'count' => $this->count,
        ];
    }
}

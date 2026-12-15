<?php

namespace App\Models;

use App\Concerns\FilteredByLetter;
use App\Concerns\HasCrawlerSync;
use App\Concerns\Hydratable;
use App\Concerns\JikanSearchable;
use App\Contracts\HydratedModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Arr;
use Jikan\Exception\BadResponseException;
use Jikan\Request\User\UserProfileRequest;

/**
 * A member of MyAnimeList (GraphQL `MyAnimeListUser`), by the username as MyAnimeList spells it.
 *
 * @property string $username
 * @property ?string $url
 * @property ?array<string, mixed> $images
 * @property ?array<string, mixed> $anime_stats
 * @property ?array<string, mixed> $manga_stats
 * @property ?array<string, list<array<string, mixed>>> $favorites
 * @property ?array<string, list<array<string, mixed>>> $last_updates
 */
class Profile extends JikanApiModel implements HydratedModel
{
    use FilteredByLetter, HasFactory;
    use HasCrawlerSync;
    use Hydratable;
    use JikanSearchable;

    /** GraphQL fields that need only the id: the parts MyAnimeList keeps in pages of their own, named by the username. */
    public const BY_ID = ['id', 'username', 'history', 'friends', 'reviews', 'recommendations', 'clubs', 'animeList', 'mangaList'];

    /** GraphQL fields every MyAnimeList list page of this model carries. */
    public const SUMMARY = ['id', 'username', 'url', 'images', 'lastOnline'];

    /** Attributes a list page refreshes in a full document. */
    public const LIST_COUNTERS = ['last_online'];

    protected array $filters = [];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'users';

    /**
     * The attributes excluded from the model's JSON form.
     *
     * @var array
     */
    protected $hidden = [
        '_id',
        'summary_only',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->displayNameFieldName = 'username';
    }

    /** REST looks a user up by the name in the URL, as typed; `username` is the one MyAnimeList spells. */
    public static function crawlKeyColumn(): string
    {
        return 'internal_username';
    }

    /** The node of a global id carries the name it was asked by, for `id` and `username`. */
    public static function stubFor(int|string $key): static
    {
        return static::stub(['internal_username' => $key, 'username' => $key], []);
    }

    /** A user is named by the username as MyAnimeList spells it. */
    protected static function summaryKey(array $item): string
    {
        return (string) $item['username'];
    }

    /** The search of users. */
    protected static function summaryFields(array $item): array
    {
        return Arr::only($item, ['username', 'url', 'images', 'last_online']);
    }

    /**
     * The username as a page of MyAnimeList can be asked for. A name is a letter, digit, `_`, `-` or `.` (never only
     * dots), so it cannot reach another page; the rest is a member MyAnimeList does not have.
     *
     * @throws BadResponseException a 404
     */
    public static function spelled(string $username): string
    {
        return preg_match('/^(?!\.+$)[\w.-]{1,32}$/', $username) ? $username : throw new BadResponseException('Not found', 404);
    }

    public static function scrape(string $username)
    {
        $data = app('JikanParser')->getUserProfile(new UserProfileRequest(self::spelled($username)));

        return json_decode(
            app('SerializerV4')
                ->serialize($data, 'json'),
            true
        );
    }

    /** A user from a list has no `mal_id` (the search document's id) yet: it is indexed once its profile is crawled. */
    public function shouldBeSearchable(): bool
    {
        return ($this->summary_only ?? false) !== true;
    }

    /**
     * Converts the model to an index-able data array.
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => (string) $this->mal_id,
            'mal_id' => (int) $this->mal_id,
            'username' => $this->username,
        ];
    }
}

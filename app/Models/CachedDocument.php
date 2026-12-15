<?php

namespace App\Models;

use App\Concerns\HasCrawlerSync;
use App\GraphQL\Exceptions\CatalogNotFoundException;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Spatie\Enum\Laravel\Enum;

/**
 * A cached MyAnimeList scraper result of a collection which has no dedicated model (anime_pictures, users_friends...).
 * The collection is chosen per instance with CachedDocument::in(). It is deliberately not searchable, so saving
 * a document never touches the search index.
 *
 * Documents are stored under a canonical key in `request_hash`, built by key() from what changes the scraped content
 * (the resource, the id and only the parameters the MyAnimeList request uses), never from the REST URL:
 *
 *   anime_pictures    anime:{id}:pictures                    anime_episodes  anime:{id}:episodes:{page}
 *   anime_episode     anime:{id}:episode:{number}            users_friends   users:{username}:friends:{page}
 *
 * REST and GraphQL read the same document through resolve(); neither needs a Request.
 */
final class CachedDocument extends JikanApiModel
{
    use HasCrawlerSync;

    protected $guarded = [];

    // these documents never had an updated_at field, don't start adding one on update()
    public $timestamps = false;

    public static function in(string $table): static
    {
        return (new self)->setTable($table);
    }

    /** The canonical key: the parts joined by ":" (enums as their value, booleans as 1/0, null as empty). */
    public static function key(mixed ...$parts): string
    {
        return implode(':', array_map(
            fn ($part) => match (true) {
                is_bool($part) => (int) $part,
                $part instanceof Enum, $part instanceof \BackedEnum => $part->value,
                default => (string) $part,
            },
            $parts
        ));
    }

    /**
     * The document `$key` of `$collection`, scraped with `$fetch` when it is missing or expired.
     *
     * @param  \Closure(MalClient, ?int): mixed  $fetch  asks MyAnimeList for `$page` (1 when null); returns what the Jikan client returned
     * @param  ?int  $ttlSeconds  how long the stored copy is fresh; null: the request's TTL
     *
     * @throws CatalogNotFoundException
     */
    public static function resolve(string $collection, string $key, \Closure $fetch, ?int $page = null, ?int $ttlSeconds = null): static
    {
        return self::in($collection)->resolveWith($key, fn () => self::scraped($fetch, $page), ttl: $ttlSeconds);
    }

    /**
     * resolve() for several keys of one collection: one read, and only the missing or expired ones are scraped.
     *
     * @param  array<string, \Closure(MalClient): mixed>  $fetches  key => what asks MyAnimeList for that document
     * @return array<string, static|CatalogNotFoundException> keyed by key; a failure is
     *                                                        returned, not thrown, so one key does not fail the others
     */
    public static function resolveMany(string $collection, array $fetches, ?int $ttlSeconds = null): array
    {
        return self::in($collection)->resolveManyWith(
            array_keys($fetches),
            fn (string $key) => self::scraped($fetches[$key], null),
            ttl: $ttlSeconds,
        );
    }

    private static function scraped(\Closure $fetch, ?int $page): array
    {
        return app('SerializerV4')->toArray(Collection::unwrap($fetch(app('JikanParser'), $page ?? 1)));
    }

    public static function crawlKeyColumn(): string
    {
        return 'request_hash';
    }

    public static function canonicalKey(int|string $id): string
    {
        return (string) $id;
    }

    public static function scrape(): never
    {
        throw new \LogicException('Not supported');
    }
}

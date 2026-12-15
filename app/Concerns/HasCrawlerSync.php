<?php

namespace App\Concerns;

use App\Events\SourceHeartbeatEvent;
use App\GraphQL\Exceptions\CatalogNotFoundException;
use App\Providers\SourceHeartbeatProvider;
use App\Support\CacheOptions;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Jikan\Exception\BadResponseException;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

/**
 * The one way MyAnimeList data reaches the base, for REST and GraphQL: read the document, crawl it only when it is
 * missing or expired (one crawl at a time per key, a 404 is remembered for SCRAPE_MISS_TTL), keep serving the stored
 * copy when MyAnimeList is down. Written with fill()+save(), so Scout reindexes.
 *
 * A model offers `static scrape(int|string $id): array`. It is looked up by `crawlKeyColumn()` (mal_id unless the
 * model overrides it) and stored with `request_hash` = `canonicalKey($id)`. CachedDocument uses the same engine for
 * the sub-collections, with the key itself as the id.
 */
trait HasCrawlerSync
{
    /** The column a lookup by `$id` reads. */
    public static function crawlKeyColumn(): string
    {
        return 'mal_id';
    }

    /** The key the document is stored under in `request_hash`, e.g. `anime:1`. */
    public static function canonicalKey(int|string $id): string
    {
        return strtolower(class_basename(static::class)).":{$id}";
    }

    /** @param  ?int  $ttl  seconds a copy stays fresh; null: the request's TTL (CacheOptions) */
    public function isFresh(bool $requireDetail = false, ?int $ttl = null): bool
    {
        // a summary-only document (written from a list page) lacks the detail page
        if ($requireDetail && ($this->attributes['summary_only'] ?? false) === true) {
            return false;
        }

        $modifiedAt = $this->modifiedAt;

        return $modifiedAt !== null && $modifiedAt->copy()->addSeconds($ttl ?? app(CacheOptions::class)->ttl())->gte(now());
    }

    /**
     * One entry, crawled when missing or expired.
     *
     * @throws CatalogNotFoundException not found (previous: the 404) or unavailable without a stored copy (previous:
     *                                  the upstream error, if any); the REST handler renders the answer from `previous`
     */
    public static function resolveFresh(int|string $id, bool $requireDetail = false): static
    {
        return (new static)->resolveWith($id, fn () => static::scrape($id), $requireDetail);
    }

    /**
     * One `whereIn` query; crawls only the entries that are missing or expired.
     *
     * @param  array<int, int|string>  $ids  the values of `crawlKeyColumn()`
     * @return array<int|string, static|CatalogNotFoundException|null> keyed by id, in the order of $ids: the model,
     *                                                                 null when MyAnimeList says 404, or the retryable CatalogNotFoundException when it is unavailable and
     *                                                                 there is no stored copy (returned, not thrown, so one id does not fail the others)
     */
    public static function resolveFreshMany(array $ids, bool $requireDetail = false): array
    {
        $result = (new static)->resolveManyWith($ids, static fn (int|string $id): array => static::scrape($id), $requireDetail);

        return array_map(
            fn ($entry) => $entry instanceof CatalogNotFoundException && ! $entry->isRetryable() ? null : $entry,
            $result
        );
    }

    /**
     * resolveWith() for several ids: one `whereIn` query, and only the missing or expired ones are crawled.
     *
     * @param  array<int, int|string>  $ids
     * @param  \Closure(int|string): array  $fetch  the attributes of one id
     * @return array<int|string, static|CatalogNotFoundException> keyed by id: the failure of one id (a 404, or
     *                                                            unavailable without a stored copy) is returned, not thrown, so it does not fail the others
     */
    public function resolveManyWith(array $ids, \Closure $fetch, bool $requireDetail = false, ?int $ttl = null): array
    {
        $column = static::crawlKeyColumn();
        $found = $this->newQuery()->whereIn($column, array_values(array_unique($ids)))->get()->keyBy($column);

        $result = [];
        foreach ($ids as $id) {
            $model = $found->get($id);
            try {
                $result[$id] = $model?->isFresh($requireDetail, $ttl)
                    ? $model
                    : $this->crawlOne($id, $model, fn () => $fetch($id), $requireDetail, $ttl);
            } catch (CatalogNotFoundException $e) {
                $result[$id] = $e;
            }
        }

        return $result;
    }

    /**
     * The document stored under `$id`, crawled with `$fetch` (returns the attributes) when missing or expired. Called
     * on a prototype, so a CachedDocument::in() keeps its collection.
     *
     * @param  \Closure(): array  $fetch
     *
     * @throws CatalogNotFoundException
     */
    public function resolveWith(int|string $id, \Closure $fetch, bool $requireDetail = false, ?int $ttl = null): static
    {
        $found = $this->newQuery()->where(static::crawlKeyColumn(), $id)->first();

        return $found?->isFresh($requireDetail, $ttl) ? $found : $this->crawlOne($id, $found, $fetch, $requireDetail, $ttl);
    }

    /** @throws CatalogNotFoundException */
    private function crawlOne(int|string $id, ?self $stale, \Closure $fetch, bool $requireDetail, ?int $ttl): static
    {
        $key = static::canonicalKey($id);
        $column = static::crawlKeyColumn();

        if (($miss = Cache::get("negative:{$key}")) !== null) {
            // what MyAnimeList said the first time, so a REST client reads the same answer
            throw CatalogNotFoundException::notFound(new BadResponseException((string) $miss, 404));
        }
        if (SourceHeartbeatProvider::isFailoverEnabled()) {
            return $stale ?? throw CatalogNotFoundException::retryable();
        }

        try {
            return Cache::lock("crawl:{$key}", 10)->block(5, function () use ($id, $key, $column, $fetch, $requireDetail, $ttl) {
                $model = $this->newQuery()->where($column, $id)->first();
                if ($model?->isFresh($requireDetail, $ttl)) {
                    return $model; // another worker crawled it while we waited
                }

                $isNew = $model === null;
                $model ??= $this->newInstance();
                $model->fill($fetch());
                if ($isNew) {
                    $model->{$column} = $id;
                    $model->createdAt = now();
                    $model->request_hash = $key;
                }
                $model->modifiedAt = now();
                if (in_array(Hydratable::class, class_uses_recursive($model), true)) {
                    $model->summary_only = false;
                }
                $model->save();
                // JsonResource answers 201 for a model created in this request; a crawled GET is a plain 200
                $model->wasRecentlyCreated = false;

                return $model;
            });
        } catch (LockTimeoutException) {
            // the other process holding the lock has probably stored it by now
            return $this->newQuery()->where($column, $id)->first() ?? $stale ?? throw CatalogNotFoundException::retryable();
        } catch (BadResponseException $e) {
            if ($e->getCode() === 404) {
                Cache::put("negative:{$key}", $e->getMessage(), config('jikan.scrape_miss_ttl'));

                throw CatalogNotFoundException::notFound($e);
            }
            if (in_array($e->getCode(), SourceHeartbeatProvider::BAD_HEALTH_STATUSES, true)) {
                event(new SourceHeartbeatEvent(SourceHeartbeatEvent::BAD_HEALTH, $e->getCode()));
            }

            return $stale ?? throw CatalogNotFoundException::retryable($e);
        } catch (TransportExceptionInterface $e) { // timeout or connection error: MyAnimeList is unreachable
            event(new SourceHeartbeatEvent(SourceHeartbeatEvent::BAD_HEALTH, $e->getCode() ?: 502));

            return $stale ?? throw CatalogNotFoundException::retryable($e);
        }
    }
}

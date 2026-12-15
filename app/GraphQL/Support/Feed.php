<?php

namespace App\GraphQL\Support;

use App\Contracts\HydratedModel;
use App\GraphQL\Exceptions\CatalogNotFoundException;
use App\Models\CachedDocument;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;

/**
 * A list of MyAnimeList (a top, a search, a season, a genre or producer page...) as a list of stored models. A page of
 * MyAnimeList is a document of `catalog_feeds` under a canonical key (`anime:top:1`), holding the ids in order (the
 * `mal_id`s, or the usernames of users) and the paging; crawling one stores every item as a summary of the model
 * (Hydratable::upsertSummary). A window of the list is read with one `whereIn`. Its freshness is `jikan.feed_ttl`, not
 * the TTL of the entries.
 *
 * @template TNode of Model&HydratedModel
 *
 * ```php
 * Feed::of(Character::class, 'character:top', fn (MalClient $jikan, int $page) => $jikan->getTopCharacters(new TopCharactersRequest($page)))
 *     ->connection($args, fn (int $offset, int $limit) => Character::query()->top()->skip($offset)->take($limit)->get());
 * ```
 */
final class Feed
{
    public const DEFAULT_FIRST = 25;

    /** MyAnimeList answers some lists in one piece (a season, a day of the schedule): the page is then as large as the list */
    public const UNPAGED = PHP_INT_MAX;

    /**
     * @param  class-string<TNode>  $model
     * @param  ?\Closure(MalClient, int): object  $request  asks MyAnimeList for a page; null when it cannot be asked
     */
    private function __construct(
        private readonly string $model,
        private readonly string $key,
        private readonly ?\Closure $request,
        private readonly int $pageSize,
        private readonly string $items,
    ) {}

    /**
     * @template T of Model&HydratedModel
     *
     * @param  class-string<T>  $model  the model its items become
     * @param  string  $key  the canonical key of the list; the page number is appended (`anime:top` -> `anime:top:1`)
     * @param  ?\Closure(MalClient, int): object  $request  asks MyAnimeList for a page of the list, e.g. `getTopCharacters`
     * @param  int  $pageSize  how many items a page of MyAnimeList holds (50 for the tops and searches)
     * @param  string  $items  where the serialized page keeps the items (`results` for most; `anime` for a season)
     * @return self<T>
     */
    public static function of(string $model, string $key, ?\Closure $request, int $pageSize = 50, string $items = 'results'): self
    {
        return new self($model, $key, $request, $pageSize, $items);
    }

    /**
     * A search of MyAnimeList: the key is the normalised text (`anime:search:{sha1}`), and a text shorter than
     * `$minLength` is not asked (MyAnimeList refuses it), so the connection comes from the fallback.
     *
     * @template T of Model&HydratedModel
     *
     * @param  class-string<T>  $model
     * @param  string  $kind  the part of the key before `search`
     * @param  \Closure(MalClient, int, string): object  $request  gets the page and the normalised text
     * @return self<T>
     */
    public static function search(string $model, string $kind, string $query, \Closure $request, int $minLength = 3): self
    {
        $query = mb_strtolower(preg_replace('/\s+/', ' ', trim($query)));

        return self::of(
            $model,
            "{$kind}:search:".sha1($query),
            mb_strlen($query) < $minLength ? null : fn (MalClient $jikan, int $page) => $request($jikan, $page, $query),
        );
    }

    /**
     * The connection for `first`/`after`: MyAnimeList's window, or `$fallback` when it cannot serve it (failover,
     * unreachable without a stored page, nothing found). The two sources order differently, so a cursor of one is
     * not a position in the other.
     *
     * @param  array{first?: ?int, after?: ?string}  $args
     * @param  \Closure(int $offset, int $limit): Collection<int, TNode>  $fallback  up to `$limit` models from `$offset`
     * @return array{edges: list<array{cursor: string, node: mixed}>, totalCount: ?int, pageInfo: array<string, mixed>}
     */
    public function connection(array $args, \Closure $fallback): array
    {
        $first = $args['first'] ?? self::DEFAULT_FIRST;
        $offset = ArrayConnection::offset($args['after'] ?? null);

        $window = $this->window($offset, $first);
        if ($window === null) {
            $nodes = $fallback($offset, $first + 1); // one more tells whether there is a next page
            $window = ['nodes' => $nodes->take($first), 'hasNextPage' => $nodes->count() > $first, 'totalCount' => null];
        }

        return ArrayConnection::window($window['nodes']->values()->all(), $offset, $window['hasNextPage'], $window['totalCount']);
    }

    /** @return array{nodes: Collection<int, TNode>, hasNextPage: bool, totalCount: ?int}|null null: use the fallback */
    private function window(int $offset, int $first): ?array
    {
        if ($this->request === null) {
            return null;
        }

        $firstPage = intdiv($offset, $this->pageSize) + 1;
        $wantedLastPage = intdiv($offset + $first - 1, $this->pageSize) + 1;
        $pages = [];
        try {
            // in sequence, stopping where MyAnimeList says the list ends: asking for a page past the end would 404
            // and throw the whole window to the fallback
            for ($number = $firstPage; $number <= $wantedLastPage; $number++) {
                $pages[] = $page = $this->page($number);
                if (! $page->getAttribute('has_next_page')) {
                    break;
                }
            }
        } catch (CatalogNotFoundException) {
            return null;
        }
        $lastPage = $firstPage + count($pages) - 1;

        $ids = array_merge(...array_map(fn (CachedDocument $page): array => (array) $page->getAttribute('ids'), $pages));
        $skip = $offset - ($firstPage - 1) * $this->pageSize;
        $window = array_slice($ids, $skip, $first);
        if ($window === [] && $offset === 0) {
            return null;
        }

        $column = $this->model::keyColumn();
        $stored = $this->model::query()->whereIn($column, $window)->get()->keyBy($column);
        $last = end($pages);

        return [
            'nodes' => collect($window)->map(fn (int|string $id) => $stored->get($id))->filter(),
            'hasNextPage' => $skip + $first < count($ids) || $last->getAttribute('has_next_page'),
            // the last page of MyAnimeList says how many there are; before it, MyAnimeList does not say
            'totalCount' => $last->getAttribute('has_next_page') ? null : ($lastPage - 1) * $this->pageSize + count((array) $last->getAttribute('ids')),
        ];
    }

    /** @throws CatalogNotFoundException */
    private function page(int $page): CachedDocument
    {
        return CachedDocument::resolve('catalog_feeds', CachedDocument::key($this->key, $page), function (MalClient $jikan, int $page) {
            $mal = app('SerializerV4')->toArray(($this->request)($jikan, $page));

            $ids = [];
            foreach ($mal[$this->items] as $item) {
                $ids[] = $this->model::upsertSummary($item)->hydrationKey();
            }

            return [
                'ids' => $ids,
                'has_next_page' => $mal['has_next_page'] ?? false,
                'last_visible_page' => $mal['last_visible_page'] ?? 1,
            ];
        }, $page, config('jikan.feed_ttl')); // the freshness of a page is the feed's, not the entry's
    }
}

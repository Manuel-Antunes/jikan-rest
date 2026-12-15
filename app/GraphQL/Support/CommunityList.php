<?php

namespace App\GraphQL\Support;

use App\GraphQL\BatchLoaders\CommunityDocumentLoader;
use App\Models\CachedDocument;
use GraphQL\Executor\Promise\Adapter\SyncPromise;
use Jikan\MyAnimeList\MalClient;
use Nuwave\Lighthouse\Execution\BatchLoader\BatchLoaderRegistry;
use Nuwave\Lighthouse\Execution\ResolveInfo;

/**
 * A list MyAnimeList keeps in documents of its own (a member's friends, reviews or list; a club's members; the recent
 * reviews...) as a connection. The documents are the ones the REST routes store, under the same keys; the lists of one
 * level of the query share a CommunityDocumentLoader, so N members read their pages with one query.
 *
 * The cursors are offsets. A page of MyAnimeList is as large as its first page (`$pageSize` says it when the document
 * cannot: a list has no `has_next_page`), which is how an offset becomes a page.
 */
final class CommunityList
{
    /**
     * @param  string  $collection  where the documents are stored (`users_friends`)
     * @param  \Closure(int): string  $key  the canonical key of a page (`users:xinil:friends:1`)
     * @param  \Closure(int): \Closure  $request  asks MyAnimeList for a page: the closure it returns gets the MalClient
     * @param  \Closure(array): array<string, mixed>  $edge  the edge of an item, without its cursor
     * @param  string  $items  where the document keeps the items
     * @param  ?int  $pageSize  items in a full page, for a list the document does not say the end of
     */
    public function __construct(
        private readonly string $collection,
        private readonly \Closure $key,
        private readonly \Closure $request,
        private readonly \Closure $edge,
        private readonly string $items = 'results',
        private readonly ?int $pageSize = null,
    ) {}

    /** @param  array{first: int, after?: ?string}  $args */
    public function connection(array $args, ResolveInfo $info): SyncPromise
    {
        $first = $args['first'];
        $offset = ArrayConnection::offset($args['after'] ?? null);

        return $this->page(1, $info)->then(function (CachedDocument $head) use ($first, $offset, $info) {
            $window = fn (array $pages, int $start): array => $this->window($pages, $start, $offset, $first);
            if (! $this->hasNext($head)) { // the list is this one page
                return $window([$head], 0);
            }
            $size = max(1, $this->pageSize ?? count($this->itemsOf($head)));
            $firstPage = intdiv($offset, $size) + 1;

            return $this->gather($firstPage, intdiv($offset + $first - 1, $size) + 1, $head, $info, [], fn (array $pages) => $window($pages, $size * ($firstPage - 1)));
        });
    }

    /**
     * Every item of a list MyAnimeList serves in one document, as edges.
     *
     * @return SyncPromise the edges
     */
    public function edges(ResolveInfo $info): SyncPromise
    {
        return $this->page(1, $info)->then(fn (CachedDocument $document): array => array_map($this->edge, $this->itemsOf($document)));
    }

    private function page(int $page, ResolveInfo $info): SyncPromise
    {
        return BatchLoaderRegistry::instance([...$info->path, "page{$page}"], fn (): CommunityDocumentLoader => new CommunityDocumentLoader)
            ->load($this->collection, ($this->key)($page), ($this->request)($page));
    }

    /**
     * The pages `$page` to `$last`, one level of the query at a time (page 1 is `$head`, already read).
     *
     * @param  list<CachedDocument>  $pages  the ones read so far
     * @param  \Closure(list<CachedDocument>): array  $done
     */
    private function gather(int $page, int $last, CachedDocument $head, ResolveInfo $info, array $pages, \Closure $done): array|SyncPromise
    {
        if ($page > $last) {
            return $done($pages);
        }
        $next = fn (CachedDocument $document): array|SyncPromise => $this->hasNext($document)
            ? $this->gather($page + 1, $last, $head, $info, [...$pages, $document], $done)
            : $done([...$pages, $document]); // the list ends here, however many items were asked for

        return $page === 1 ? $next($head) : $this->page($page, $info)->then($next);
    }

    /**
     * @param  list<CachedDocument>  $pages  consecutive pages, the first of them starting at the item `$start`
     */
    private function window(array $pages, int $start, int $offset, int $first): array
    {
        $items = array_merge(...array_map($this->itemsOf(...), $pages));
        $skip = $offset - $start;
        $hasNext = $this->hasNext(end($pages));

        $edges = [];
        foreach (array_slice($items, $skip, $first) as $index => $item) {
            $edges[] = ['cursor' => base64_encode('offset:'.($offset + $index + 1)), ...($this->edge)($item)];
        }

        return [
            'edges' => $edges,
            'totalCount' => $hasNext ? null : $start + count($items),
            'pageInfo' => ArrayConnection::pageInfo($edges, $skip + $first < count($items) || $hasNext, $offset > 0),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function itemsOf(CachedDocument $document): array
    {
        return array_values((array) ($document->getAttribute($this->items) ?? []));
    }

    private function hasNext(CachedDocument $document): bool
    {
        return $this->pageSize === null ? (bool) $document->getAttribute('has_next_page') : count($this->itemsOf($document)) >= $this->pageSize;
    }
}

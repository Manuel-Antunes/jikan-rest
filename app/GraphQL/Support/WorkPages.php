<?php

namespace App\GraphQL\Support;

use App\Models\CachedDocument;

/**
 * A connection over a list MyAnimeList serves in pages of its own size (reviews, news, user updates, episode videos):
 * the first page is already read (batched), the next ones only when `first`/`after` reach past it, one after the other.
 * MyAnimeList says whether a page has a next one, never how many items there are: `totalCount` is known only when the
 * last page has been read.
 */
final class WorkPages
{
    /**
     * @param  \Closure(int): CachedDocument  $page  the document of a page of MyAnimeList (the first is `$first`)
     * @param  \Closure(array<string, mixed>): mixed  $node  the node of an item of the document
     * @param  array{first: int, after?: ?string}  $args
     * @param  string  $items  where the document keeps its list
     */
    public static function connection(CachedDocument $first, \Closure $page, \Closure $node, array $args, string $items = 'results'): array
    {
        $offset = ArrayConnection::offset($args['after'] ?? null);
        $end = $offset + $args['first'];

        $document = $first;
        $list = [];
        for ($number = 1; ; $document = $page(++$number)) {
            $list = [...$list, ...($document->getAttribute($items) ?? [])];
            if (count($list) > $end || ! $document->getAttribute('has_next_page')) {
                break;
            }
        }

        $complete = ! $document->getAttribute('has_next_page');

        return ArrayConnection::window(
            array_map($node, array_slice($list, $offset, $args['first'])),
            $offset,
            count($list) > $end || ! $complete,
            $complete ? count($list) : null,
        );
    }
}

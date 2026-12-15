<?php

namespace App\GraphQL\Support;

use App\Support\CursorPaginator;

/** A Relay connection answered from an array that is already in memory, paged with `first`/`after` offset cursors. */
final class ArrayConnection
{
    /**
     * @param  list<array<string, mixed>>  $edges  the edges without their cursor
     * @param  array{first: int, after?: ?string}  $args
     */
    public static function make(array $edges, array $args): array
    {
        $page = CursorPaginator::makeFromArray($edges, $args['after'] ?? null, $args['first']);
        $items = [];
        foreach ($page['items'] as $index => $edge) {
            $items[] = ['cursor' => base64_encode('offset:'.($index + 1)), ...$edge];
        }

        return [
            'edges' => $items,
            'totalCount' => $page['totalCount'],
            'pageInfo' => self::pageInfo($items, $page['hasMore'], $page['firstCursor'] !== null),
        ];
    }

    /** The offset an `after` cursor points at (0 for none, or one that is not ours). */
    public static function offset(?string $after): int
    {
        return $after !== null && preg_match('~^offset:(\d+)$~', (string) base64_decode($after, true), $m) ? (int) $m[1] : 0;
    }

    /**
     * A connection from the nodes that start at `$offset` of a list that is not in memory.
     *
     * @param  list<mixed>  $nodes
     */
    public static function window(array $nodes, int $offset, bool $hasNextPage, ?int $totalCount): array
    {
        $edges = [];
        foreach ($nodes as $index => $node) {
            $edges[] = ['cursor' => base64_encode('offset:'.($offset + $index + 1)), 'node' => $node];
        }

        return ['edges' => $edges, 'totalCount' => $totalCount, 'pageInfo' => self::pageInfo($edges, $hasNextPage, $offset > 0)];
    }

    /** @param  list<array{cursor: string}>  $edges */
    public static function pageInfo(array $edges, bool $hasNextPage, bool $hasPreviousPage): array
    {
        return [
            'hasNextPage' => $hasNextPage,
            'hasPreviousPage' => $hasPreviousPage,
            'startCursor' => $edges[0]['cursor'] ?? null,
            'endCursor' => $edges === [] ? null : $edges[array_key_last($edges)]['cursor'],
        ];
    }
}

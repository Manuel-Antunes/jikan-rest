<?php

namespace App\Support;

use Illuminate\Support\Collection;

final class CursorPaginator
{
    public static function makeFromArray(array $items, ?string $cursor = null, int $perPage = 25): array
    {
        $offset = 0;

        if ($cursor !== null) {
            $decoded = base64_decode($cursor, true);
            if ($decoded !== false) {
                $decoded = (string) $decoded;
                if (preg_match('~offset:(\d+)~', $decoded, $m)) {
                    $offset = (int) $m[1];
                }
            }
        }

        $paginated = array_slice($items, $offset, $perPage, true);
        $nextCursor = null;
        $prevCursor = null;

        $total = count($items);
        $nextOffset = min($offset + $perPage, $total);
        if ($nextOffset > $offset && $nextOffset < $total) {
            $nextCursor = base64_encode('offset:'.$nextOffset);
        }

        if ($offset > 0) {
            $prevOffset = max(0, $offset - $perPage);
            if ($prevOffset < $offset) {
                $prevCursor = base64_encode('offset:'.$prevOffset);
            }
        }

        return [
            'items' => $paginated,
            'totalCount' => $total,
            'firstCursor' => $prevCursor,
            'lastCursor' => $nextCursor,
            'hasMore' => $nextOffset < $total,
        ];
    }

    public static function makeForward($items, ?string $cursor, int $perPage): array
    {
        $collection = $items instanceof Collection ? $items : collect($items);

        $offset = 0;

        if ($cursor !== null) {
            $decoded = base64_decode($cursor, true);
            if ($decoded !== false) {
                $decoded = (string) $decoded;
                if (preg_match('~offset:(\d+)~', $decoded, $m)) {
                    $offset = (int) $m[1];
                }
            }
        }

        $collectionCount = $collection->count();
        $start = $offset;
        $end = min($offset + $perPage, $collectionCount);

        $paginated = $collection->splice($start, $end - $start)->values()->all();

        $nextCursor = null;
        $prevCursor = null;

        $nextOffset = min($offset + $perPage, $collectionCount);
        if ($nextOffset > $offset && $nextOffset < $collectionCount) {
            $nextCursor = base64_encode('offset:'.$nextOffset);
        }

        if ($offset > 0) {
            $prevOffset = max(0, $offset - $perPage);
            if ($prevOffset < $offset) {
                $prevCursor = base64_encode('offset:'.$prevOffset);
            }
        }

        return [
            'items' => $paginated,
            'totalCount' => $collectionCount,
            'firstCursor' => $prevCursor,
            'lastCursor' => $nextCursor,
            'hasMore' => $nextOffset < $collectionCount,
        ];
    }

    public static function makeBackward($items, ?string $cursor, int $perPage): array
    {
        $collection = $items instanceof Collection ? $items : collect($items);

        $collectionCount = $collection->count();
        $offset = 0;

        if ($cursor !== null) {
            $decoded = base64_decode($cursor, true);
            if ($decoded !== false) {
                $decoded = (string) $decoded;
                if (preg_match('~offset:(\d+)~', $decoded, $m)) {
                    $offset = (int) $m[1];
                }
            }
        }

        $start = max(0, $collectionCount - $perPage);
        $end = $collectionCount;

        $paginated = $collection->splice($start, $end - $start)->values()->all();

        $nextCursor = null;
        $prevCursor = null;

        if ($start > 0) {
            $prevCursor = base64_encode('offset:'.$start);
        }

        return [
            'items' => $paginated,
            'totalCount' => $collectionCount,
            'firstCursor' => $prevCursor,
            'lastCursor' => $nextCursor,
            'hasMore' => $start > 0,
        ];
    }

    public static function makeAround($items, ?string $cursor, int $around): array
    {
        $collection = $items instanceof Collection ? $items : collect($items);

        $collectionCount = $collection->count();
        $centerIndex = 0;

        if ($cursor !== null) {
            $decoded = base64_decode($cursor, true);
            if ($decoded !== false) {
                $decoded = (string) $decoded;
                if (preg_match('~ep:(\d+)~', $decoded, $m)) {
                    $centerIndex = (int) $m[1];
                }
            }
        }

        $half = (int) floor($around / 2);
        $start = max(0, $centerIndex - $half);
        $end = min($collectionCount, $centerIndex + $half + 1);

        if ($end - $start < $around) {
            $start = max(0, $end - $around);
        }

        $paginated = [];

        for ($i = $start; $i < $end; $i++) {
            $paginated[] = $collection->get($i);
        }

        $nextCursor = null;
        $prevCursor = null;

        if ($end < $collectionCount) {
            $nextCursor = base64_encode('ep:'.$end);
        }

        if ($start > 0) {
            $prevCursor = base64_encode('ep:'.$start);
        }

        return [
            'items' => $paginated,
            'totalCount' => $collectionCount,
            'firstCursor' => $prevCursor,
            'lastCursor' => $nextCursor,
            'hasMore' => $end < $collectionCount || $start > 0,
        ];
    }
}

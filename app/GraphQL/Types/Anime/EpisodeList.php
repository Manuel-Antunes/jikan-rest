<?php

namespace App\GraphQL\Types\Anime;

use App\GraphQL\Support\ArrayConnection;
use App\GraphQL\Support\EpisodePages;
use App\Models\Anime;

/** `episodeList`: a window of episodes by number, with cursors that hold the number (`ep:N`). */
final class EpisodeList
{
    /** @param  array{first: int, after?: ?string, last?: ?int, before?: ?string, around?: ?int}  $args */
    public function __invoke(Anime $root, array $args): array
    {
        $pages = new EpisodePages((int) $root->mal_id);
        $first = $args['first'];

        if (isset($args['around'])) {
            $from = max(1, $args['around'] - intdiv($first, 2));
            [$episodes, $hasNext] = $pages->forward($from, $first);
            $hasPrevious = $from > 1;
            if (count($episodes) < $first && $from > 1) { // the number is near or past the end: end on the last episode
                [$episodes, $hasPrevious] = $pages->backward(PHP_INT_MAX, $first);
                $hasNext = false;
            }
        } elseif (isset($args['last']) || isset($args['before'])) {
            $before = self::number($args['before'] ?? null);
            [$episodes, $hasPrevious] = $pages->backward($before === null ? PHP_INT_MAX : $before - 1, $args['last'] ?? $first);
            $hasNext = $before !== null;
        } else {
            $after = self::number($args['after'] ?? null);
            [$episodes, $hasNext] = $pages->forward(($after ?? 0) + 1, $first);
            $hasPrevious = $after !== null;
        }

        $edges = array_map(fn (array $episode): array => [
            'cursor' => base64_encode("ep:{$episode['mal_id']}"),
            'node' => $episode,
        ], $episodes);

        return [
            'edges' => $edges,
            'totalCount' => fn (): int => $pages->total(),
            'pageInfo' => ArrayConnection::pageInfo($edges, $hasNext, $hasPrevious),
        ];
    }

    private static function number(?string $cursor): ?int
    {
        return $cursor !== null && preg_match('~^ep:(\d+)$~', (string) base64_decode($cursor, true), $m) ? (int) $m[1] : null;
    }
}

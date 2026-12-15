<?php

namespace App\GraphQL\Support;

/**
 * Reads the strings MyAnimeList lists openings and endings as, e.g.
 * `#1: "Guren no Yumiya (紅蓮の弓矢)" by Linked Horizon (eps 1-13)` (the `#1:` is left out on single-song lists).
 */
final class ThemeSongParser
{
    private const PATTERN = '/^(?:#?\d+:\s*)?"(?<title>.+?)"\s+by\s+(?<by>.+?)(?:\s+\(eps?\s+(?<eps>[^)]*)\))?$/u';

    /** @param  'OPENING'|'ENDING'  $kind */
    public static function parse(string $raw, string $kind, int $sequence): array
    {
        $song = [
            'kind' => $kind,
            'sequence' => $sequence,
            'title' => null,
            'japaneseTitle' => null,
            'performer' => null,
            'performerNative' => null,
            'episodes' => [],
            'raw' => $raw,
        ];

        if (! preg_match(self::PATTERN, trim($raw), $m)) {
            return $song; // unreadable: keep only kind, sequence and raw
        }

        [$song['title'], $song['japaneseTitle']] = self::withNative($m['title']);
        [$song['performer'], $song['performerNative']] = self::withNative($m['by']);
        $song['episodes'] = self::episodes($m['eps'] ?? '');

        return $song;
    }

    /** @return array{0: string, 1: ?string} `Name (ネイム)` -> [Name, ネイム]; a trailing note in ASCII stays in the name */
    private static function withNative(string $text): array
    {
        if (preg_match('/^(.*?)\s*\(([^()]*[^\x00-\x7F][^()]*)\)$/u', $text, $m)) {
            return [$m[1], $m[2]];
        }

        return [$text, null];
    }

    /** @return list<array{from: int, to: ?int}> `1-13, 15` -> two ranges; `14-` is open ended; [] when unreadable */
    private static function episodes(string $text): array
    {
        $ranges = [];
        foreach (array_filter(array_map('trim', explode(',', $text))) as $part) {
            if (! preg_match('/^(\d+)(?:\s*-\s*(\d*))?$/', $part, $m)) {
                return [];
            }
            $to = ! isset($m[2]) ? (int) $m[1] : ($m[2] === '' ? null : (int) $m[2]);
            $ranges[] = ['from' => (int) $m[1], 'to' => $to];
        }

        return $ranges;
    }
}

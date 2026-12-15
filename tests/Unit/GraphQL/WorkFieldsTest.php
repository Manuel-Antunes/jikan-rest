<?php

namespace Tests\Unit\GraphQL;

use App\GraphQL\Support\DateFormatter;
use App\GraphQL\Support\ThemeSongParser;
use App\GraphQL\Types\Anime\Genres;
use App\Models\Anime;
use App\Models\Manga;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WorkFieldsTest extends TestCase
{
    #[DataProvider('dates')]
    public function test_date_formatter(?array $prop, ?string $expected): void
    {
        $this->assertSame($expected, DateFormatter::format($prop));
    }

    public static function dates(): array
    {
        return [
            'full' => [['day' => 3, 'month' => 4, 'year' => 1998], '1998-04-03'],
            'month and year' => [['day' => null, 'month' => 4, 'year' => 1998], '1998-04'],
            'year only' => [['day' => null, 'month' => null, 'year' => 1999], '1999'],
            'unknown' => [['day' => null, 'month' => null, 'year' => null], null],
            'missing' => [null, null],
        ];
    }

    public function test_genres_merge_the_four_lists_and_filter_by_kind(): void
    {
        $anime = Anime::stub([
            'genres' => [['mal_id' => 1, 'name' => 'Action']],
            'explicit_genres' => [['mal_id' => 9, 'name' => 'Ecchi']],
            'themes' => [['mal_id' => 2, 'name' => 'Space']],
            'demographics' => [['mal_id' => 3, 'name' => 'Shounen']],
        ], ['*']);
        $genres = new Genres;
        $kindsOf = fn (array $args) => array_column($genres($anime, $args), 'kind', 'mal_id');

        $this->assertSame([1 => 'GENRE', 9 => 'EXPLICIT', 2 => 'THEME', 3 => 'DEMOGRAPHIC'], $kindsOf([]));
        $this->assertSame([1 => 'GENRE', 9 => 'EXPLICIT', 2 => 'THEME', 3 => 'DEMOGRAPHIC'], $kindsOf(['kinds' => null]));
        $this->assertSame([2 => 'THEME', 3 => 'DEMOGRAPHIC'], $kindsOf(['kinds' => ['THEME', 'DEMOGRAPHIC']]));
        $this->assertSame([], $kindsOf(['kinds' => []]));
        $this->assertSame(['anime-1', 'anime-9', 'anime-2', 'anime-3'], array_column($genres($anime, []), 'id'), 'the media makes the id unique');
        $this->assertSame(['manga-7'], array_column($genres(Manga::stub(['genres' => [['mal_id' => 7, 'name' => 'Drama']]], ['*']), []), 'id'));
    }

    #[DataProvider('themeSongs')]
    public function test_theme_song_parser(string $raw, array $expected): void
    {
        $song = ThemeSongParser::parse($raw, 'OPENING', 2);

        $this->assertSame(['kind' => 'OPENING', 'sequence' => 2, 'raw' => $raw], array_intersect_key($song, array_flip(['kind', 'sequence', 'raw'])));
        $this->assertEquals($expected, array_diff_key($song, array_flip(['kind', 'sequence', 'raw'])));
    }

    public static function themeSongs(): array
    {
        $none = ['title' => null, 'japaneseTitle' => null, 'performer' => null, 'performerNative' => null, 'episodes' => []];

        return [
            'numbered, with native title' => ['#1: "Guren no Yumiya (紅蓮の弓矢)" by Linked Horizon (eps 1-13)', [
                'title' => 'Guren no Yumiya', 'japaneseTitle' => '紅蓮の弓矢', 'performer' => 'Linked Horizon', 'performerNative' => null,
                'episodes' => [['from' => 1, 'to' => 13]],
            ]],
            'single song, no numbering, native performer' => ['"Zankyou Sanka" by Aimer (エメ) (eps 1-12)', [
                'title' => 'Zankyou Sanka', 'japaneseTitle' => null, 'performer' => 'Aimer', 'performerNative' => 'エメ',
                'episodes' => [['from' => 1, 'to' => 12]],
            ]],
            'ascii parenthesis stays in the title' => ['#2: "Hello (TV Size)" by Someone', [
                'title' => 'Hello (TV Size)', 'japaneseTitle' => null, 'performer' => 'Someone', 'performerNative' => null, 'episodes' => [],
            ]],
            'several ranges, one open ended' => ['#3: "A" by B (eps 1-3, 5, 7-)', [
                'title' => 'A', 'japaneseTitle' => null, 'performer' => 'B', 'performerNative' => null,
                'episodes' => [['from' => 1, 'to' => 3], ['from' => 5, 'to' => 5], ['from' => 7, 'to' => null]],
            ]],
            'unreadable episodes are dropped' => ['#1: "A" by B (eps ??)', [
                'title' => 'A', 'japaneseTitle' => null, 'performer' => 'B', 'performerNative' => null, 'episodes' => [],
            ]],
            'unreadable string keeps only raw' => ['Some free text', $none],
        ];
    }
}

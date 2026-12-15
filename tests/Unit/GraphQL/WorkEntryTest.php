<?php

namespace Tests\Unit\GraphQL;

use App\GraphQL\Types\Anime\Reviews as AnimeReviews;
use App\GraphQL\Types\Anime\UserUpdates as AnimeUserUpdates;
use App\GraphQL\Types\Manga\Reviews as MangaReviews;
use App\GraphQL\Types\Manga\UserUpdates as MangaUserUpdates;
use App\Models\Anime;
use App\Models\Manga;
use Tests\TestCase;

/** A review or a list update of a work does not carry the work: the node gets an `entry` that names it. */
class WorkEntryTest extends TestCase
{
    private function node(object $field, array $item, Anime|Manga $work): array
    {
        return (new \ReflectionMethod($field, 'node'))->invoke($field, $item, $work);
    }

    public function test_the_entry_is_the_work_with_whatever_the_node_knows_of_it(): void
    {
        $anime = Anime::stub(['mal_id' => 1, 'title' => 'Bebop', 'url' => 'https://myanimelist.net/anime/1', 'images' => ['jpg' => ['image_url' => 'i']]], []);

        $this->assertSame(
            ['mal_id' => 5, 'entry' => ['mal_id' => 1, 'type' => 'anime', 'title' => 'Bebop', 'url' => 'https://myanimelist.net/anime/1', 'images' => ['jpg' => ['image_url' => 'i']]]],
            $this->node(new AnimeReviews, ['mal_id' => 5], $anime),
        );
        $this->assertSame(
            ['score' => 7, 'entry' => ['mal_id' => 1, 'type' => 'anime', 'title' => 'Bebop', 'url' => 'https://myanimelist.net/anime/1', 'images' => ['jpg' => ['image_url' => 'i']]]],
            $this->node(new AnimeUserUpdates, ['score' => 7], $anime),
        );
    }

    public function test_a_bare_stub_names_the_work_by_id_and_type_only(): void
    {
        $this->assertSame(['entry' => ['mal_id' => 2, 'type' => 'manga']], $this->node(new MangaReviews, [], Manga::stubFor(2)));
        $this->assertSame(['entry' => ['mal_id' => 2, 'type' => 'manga']], $this->node(new MangaUserUpdates, [], Manga::stubFor(2)));
    }
}

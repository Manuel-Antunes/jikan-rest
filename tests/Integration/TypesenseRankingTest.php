<?php

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Tests\Integration;

use App\Models\Anime;
use App\Models\Character;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/** The order of a text search in Typesense: relevance, then popularity, then a fixed tie-break. */
class TypesenseRankingTest extends IntegrationTestCase
{
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    public function test_an_entry_with_no_popularity_ranks_after_the_popular_ones_with_the_same_text(): void
    {
        // a summary document (a list page stored it) has no popularity until its detail page is crawled
        $this->anime(10, 'Moon Patrol', ['popularity' => null, 'rank' => null, 'summary_only' => true]);
        $this->anime(20, 'Moon Patrol', ['popularity' => 900]);
        $this->anime(30, 'Moon Patrol', ['popularity' => 5]);

        $this->assertSame([30, 20, 10], $this->malIds(Anime::search('moon patrol')->get()));
    }

    public function test_equal_relevance_and_popularity_are_ordered_by_mal_id(): void
    {
        foreach ([30, 10, 20] as $malId) {
            $this->anime($malId, 'Star Ocean', ['popularity' => 7]);
        }

        $this->assertSame([10, 20, 30], $this->malIds(Anime::search('star ocean')->get()));
    }

    public function test_short_queries_keep_a_fixed_order_too(): void
    {
        foreach ([30, 10, 20] as $malId) {
            $this->anime($malId, 'Ga', ['popularity' => 7]);
        }

        $this->assertSame([10, 20, 30], $this->malIds(Anime::search('ga')->get()));
    }

    public function test_a_requested_order_keeps_the_tie_break(): void
    {
        foreach ([30, 10, 20] as $malId) {
            $this->anime($malId, 'Star Ocean', ['score' => 8.1]);
        }
        $this->anime(40, 'Star Ocean', ['score' => 9.0]);

        $this->assertSame([40, 10, 20, 30], $this->malIds(Anime::search('star ocean')->orderBy('score', 'desc')->get()));
    }

    public function test_a_short_query_with_a_requested_order_puts_relevance_first_and_keeps_the_tie_break(): void
    {
        foreach ([30, 10, 20] as $malId) {
            $this->anime($malId, 'Ga', ['score' => 8.1]);
        }
        $this->anime(40, 'Ga', ['score' => 9.0]);

        $this->assertSame([40, 10, 20, 30], $this->malIds(Anime::search('ga')->orderBy('score', 'desc')->get()));
    }

    public function test_characters_with_the_same_name_are_ordered_by_mal_id(): void
    {
        foreach ([30, 10, 20] as $malId) {
            Character::factory()->create(['mal_id' => $malId, 'name' => 'Light Yagami', 'member_favorites' => 1]);
        }

        $this->assertSame([10, 20, 30], $this->malIds(Character::search('light yagami')->get()));
    }

    public function test_a_synonym_with_a_hyphen_is_found_by_its_parts(): void
    {
        // Typesense drops a hyphen inside a word ("Kaguya-sama" is the token "kaguyasama"); the infix fallback still
        // finds it, so synonyms need no simplified copy like the titles have (jikan-rest#633 adds one)
        $this->anime(37999, 'Unrelated Main Title', ['titles' => [
            ['type' => 'Default', 'title' => 'Unrelated Main Title'],
            ['type' => 'Synonym', 'title' => 'Kaguya-sama Love Is War'],
        ]]);
        $this->anime(99, 'Something Else');

        $this->assertSame([37999], $this->malIds(Anime::search('kaguya sama')->get()));
    }

    private function anime(int $malId, string $title, array $attributes = []): Anime
    {
        return Anime::factory()->create([
            'mal_id' => $malId,
            'title' => $title,
            'title_english' => null,
            'title_japanese' => null,
            'titles' => [['type' => 'Default', 'title' => $title]],
            ...$attributes,
        ]);
    }

    /** @return list<int> */
    private function malIds(iterable $models): array
    {
        return collect($models)->map(fn ($model) => (int) $model->mal_id)->values()->all();
    }
}

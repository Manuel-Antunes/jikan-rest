<?php

namespace Tests\Integration\GraphQL;

use App\Models\Anime;
use App\Providers\SourceHeartbeatProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Jikan\Exception\BadResponseException;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\Concerns\UsesFakeMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/** Query.topAnimes (the top of MyAnimeList), Query.animes with a text (its search) and Anime.recommendations. */
class AnimeListsTest extends IntegrationTestCase
{
    use MakesGraphQLRequests;
    use UsesFakeMyAnimeList;
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    private const PAGE = 'edges { cursor node { id title } } pageInfo { hasNextPage hasPreviousPage startCursor endCursor } totalCount';

    protected function tearDown(): void
    {
        $this->forgetSourceHealth(); // an unavailable answer is a bad heartbeat, and a few of them lock the failover for the tests that follow
        parent::tearDown();
    }

    private function forgetSourceHealth(): void
    {
        SourceHeartbeatProvider::clearEvents();
        SourceHeartbeatProvider::clearFailoverLock();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->searchIndexModelCleanupList = [Anime::class];
        Cache::flush();
        $this->forgetSourceHealth();
    }

    private function cursor(int $offset): string
    {
        return base64_encode("offset:{$offset}");
    }

    private function stored(int $id, array $attributes = []): Anime
    {
        return Anime::factory()->createOne(['mal_id' => $id, 'title' => "Stored {$id}", 'score' => 8.5, 'createdAt' => now(), 'modifiedAt' => now(), ...$attributes]);
    }

    private function topPages(int ...$pages): array
    {
        return array_combine(
            array_map(fn (int $page) => "top:{$page}", $pages),
            array_map(fn (int $page) => $this->jikanTop(range(($page - 1) * 50 + 1, $page * 50)), $pages),
        );
    }

    public function test_the_top_spans_two_pages_of_my_anime_list_and_crawls_each_only_once(): void
    {
        $this->givenMyAnimeListServes($this->topPages(1, 2, 3));

        $this->graphQL('{ topAnimes(first: 30, after: "'.$this->cursor(40).'") { '.self::PAGE.' } }')
            ->assertJsonCount(30, 'data.topAnimes.edges')
            ->assertJsonPath('data.topAnimes.edges.0', ['cursor' => $this->cursor(41), 'node' => ['id' => $this->gid('Anime', 41), 'title' => 'Top 41']])
            ->assertJsonPath('data.topAnimes.edges.29.node.title', 'Top 70')
            ->assertJsonPath('data.topAnimes.pageInfo', ['hasNextPage' => true, 'hasPreviousPage' => true, 'startCursor' => $this->cursor(41), 'endCursor' => $this->cursor(70)])
            ->assertJsonPath('data.topAnimes.totalCount', null);
        $this->assertSame(['top:1', 'top:2'], $this->requested);

        $this->graphQL('{ topAnimes(first: 30, after: "'.$this->cursor(40).'") { edges { node { id } } } }')->assertJsonCount(30, 'data.topAnimes.edges');
        $this->assertSame(['top:1', 'top:2'], $this->requested, 'within the TTL nothing is crawled again');

        $this->graphQL('{ topAnimes(first: 30, after: "'.$this->cursor(80).'") { edges { node { title } } } }')
            ->assertJsonPath('data.topAnimes.edges.0.node.title', 'Top 81');
        $this->assertSame(['top:1', 'top:2', 'top:3'], $this->requested, 'only the page that was not stored');
    }

    public function test_a_feed_page_is_crawled_again_when_its_own_ttl_expires(): void
    {
        $this->givenMyAnimeListServes($this->topPages(1));
        $query = '{ topAnimes(first: 1) { edges { node { id } } } }';

        $this->graphQL($query);
        $this->travel(config('jikan.feed_ttl') - 1)->seconds();
        $this->graphQL($query);
        $this->assertSame(['top:1'], $this->requested);

        $this->travel(2)->seconds(); // far less than the default of a day for animes
        $this->graphQL($query);
        $this->assertSame(['top:1', 'top:1'], $this->requested);
    }

    public function test_the_last_page_of_my_anime_list_knows_the_total(): void
    {
        $this->givenMyAnimeListServes(['top:1' => $this->jikanTop([1, 2, 3], hasNextPage: false)]);

        $this->graphQL('{ topAnimes(first: 2, after: "'.$this->cursor(1).'") { '.self::PAGE.' } }')
            ->assertJsonPath('data.topAnimes.totalCount', 3)
            ->assertJsonPath('data.topAnimes.pageInfo.hasNextPage', false)
            ->assertJsonPath('data.topAnimes.pageInfo.endCursor', $this->cursor(3));
    }

    public function test_card_fields_need_no_hydration_and_a_detail_field_loads_the_page_in_one_batch(): void
    {
        $this->givenMyAnimeListServes($this->topPages(1) + ['anime:1' => $this->jikanAnime(1, 'Full 1'), 'anime:2' => $this->jikanAnime(2, 'Full 2'), 'anime:3' => $this->jikanAnime(3, 'Full 3')]);
        $this->graphQL('{ topAnimes(first: 3) { edges { node { id } } } }'); // stores the page

        $card = '{ topAnimes(first: 3) { edges { node { id title imageUrl score mediaType episodes startDate } } } }';
        $queries = $this->countMongoQueries(fn () => $this->graphQL($card)
            ->assertJsonPath('data.topAnimes.edges.0.node', [
                'id' => $this->gid('Anime', 1), 'title' => 'Top 1', 'imageUrl' => 'https://cdn.myanimelist.net/images/anime/1/1l.jpg',
                'score' => 8.99, 'mediaType' => 'TV', 'episodes' => 12, 'startDate' => '1998-04',
            ]));
        $this->assertSame(2, $queries); // the feed page, and its animes
        $this->assertSame(['top:1'], $this->requested);

        $detail = '{ topAnimes(first: 3) { edges { node { id background } } } }';
        $this->countMongoQueries(fn () => $this->graphQL($detail)
            ->assertJsonCount(3, 'data.topAnimes.edges')
            ->assertJsonMissingPath('errors'));
        $this->assertSame(['top:1', 'anime:1', 'anime:2', 'anime:3'], $this->requested, 'each anime crawled once');
        $reads = array_filter(DB::connection('mongodb')->getQueryLog(), fn (array $log) => str_contains($log['query'], '"find" : "anime"') && str_contains($log['query'], '$in'));
        $this->assertCount(2, $reads, 'the animes of the page, and one read of the three to hydrate');
    }

    public function test_the_top_falls_back_to_the_local_catalog_by_score_when_my_anime_list_is_unavailable(): void
    {
        $this->stored(1, ['score' => 7.0]);
        $this->stored(2, ['score' => 9.0]);
        $this->stored(3, ['score' => 8.0]);
        $this->givenMyAnimeListServes(['top:1' => new BadResponseException('Service unavailable', 503)]);
        $query = fn (int $offset) => '{ topAnimes(first: 2, after: "'.$this->cursor($offset).'") { '.self::PAGE.' } }';

        $this->graphQL($query(0))
            ->assertJsonPath('data.topAnimes.edges.*.node.title', ['Stored 2', 'Stored 3'])
            ->assertJsonPath('data.topAnimes.pageInfo', ['hasNextPage' => true, 'hasPreviousPage' => false, 'startCursor' => $this->cursor(1), 'endCursor' => $this->cursor(2)]);
        $this->graphQL($query(2))
            ->assertJsonPath('data.topAnimes.edges.*.node.title', ['Stored 1'])
            ->assertJsonPath('data.topAnimes.pageInfo.hasNextPage', false);

        SourceHeartbeatProvider::setFailoverLock(time());
        try {
            $this->requested = [];
            $this->graphQL($query(0))->assertJsonPath('data.topAnimes.edges.0.node.title', 'Stored 2');
            $this->assertSame([], $this->requested);
        } finally {
            SourceHeartbeatProvider::clearFailoverLock();
        }
    }

    public function test_a_search_answers_in_the_order_of_my_anime_list_and_stores_what_it_found(): void
    {
        $this->givenMyAnimeListServes(['search:naruto:1' => $this->jikanSearch([30, 10, 20])]);
        $query = fn (string $text) => '{ animes(query: "'.$text.'", first: 10) { '.self::PAGE.' } }';

        $this->graphQL($query('  Naruto '))
            ->assertJsonPath('data.animes.edges.*.node.title', ['Found 30', 'Found 10', 'Found 20'])
            ->assertJsonPath('data.animes.totalCount', 3);
        $this->graphQL($query('NARUTO'))->assertJsonCount(3, 'data.animes.edges');
        $this->assertSame(['search:naruto:1'], $this->requested, 'the normalised query is the key');
        $this->assertTrue(Anime::query()->where('mal_id', 10)->first()->summary_only);
    }

    public function test_a_search_falls_back_to_the_search_engine_when_my_anime_list_has_nothing_or_is_unavailable(): void
    {
        $this->stored(1, ['title' => 'Cowboy Bebop']);
        $this->stored(2, ['title' => 'Samurai Champloo']);
        $this->givenMyAnimeListServes(['search:bebop:1' => $this->jikanSearch([])]);
        $query = '{ animes(query: "bebop", first: 5) { '.self::PAGE.' } }';

        $this->graphQL($query)
            ->assertJsonPath('data.animes.edges.*.node.title', ['Cowboy Bebop'])
            ->assertJsonPath('data.animes.edges.0.cursor', $this->cursor(1))
            ->assertJsonPath('data.animes.pageInfo.hasNextPage', false);
        $this->assertSame(['search:bebop:1'], $this->requested);

        $this->givenMyAnimeListServes(['search:champloo:1' => new BadResponseException('Too many requests', 429)]);
        $this->graphQL('{ animes(query: "champloo") { edges { node { title } } } }')
            ->assertJsonPath('data.animes.edges.*.node.title', ['Samurai Champloo']);
    }

    public function test_a_query_of_less_than_three_characters_never_asks_my_anime_list(): void
    {
        $this->stored(1, ['title' => 'Ox']);
        $this->givenMyAnimeListServes([]);

        $this->graphQL('{ animes(query: "ox") { edges { node { title } } } }')
            ->assertJsonPath('data.animes.edges.*.node.title', ['Ox']);
        $this->assertSame([], $this->requested);
    }

    public function test_recommendations_are_the_most_voted_first_and_limited_by_first(): void
    {
        $this->stored(1);
        $entry = fn (int $id) => ['mal_id' => $id, 'url' => "https://example.test/anime/{$id}", 'title' => "Recommended {$id}", 'images' => ['jpg' => ['image_url' => "https://example.test/{$id}.jpg"]]];
        DB::table('anime_recommendations')->insert(['request_hash' => 'anime:1:recommendations', 'createdAt' => now(), 'modifiedAt' => now(), 'recommendations' => [
            ['entry' => $entry(2), 'votes' => 3], ['entry' => $entry(3), 'votes' => 9], ['entry' => $entry(4), 'votes' => 5],
        ]]);
        $this->givenMyAnimeListServes([]);

        $this->graphQL('{ anime(by: {malId: 1}) { recommendations { totalCount edges { votes node { id title imageUrl } } } } }')
            ->assertExactJson(['data' => ['anime' => ['recommendations' => ['totalCount' => 3, 'edges' => [
                ['votes' => 9, 'node' => ['id' => $this->gid('Anime', 3), 'title' => 'Recommended 3', 'imageUrl' => 'https://example.test/3.jpg']],
                ['votes' => 5, 'node' => ['id' => $this->gid('Anime', 4), 'title' => 'Recommended 4', 'imageUrl' => 'https://example.test/4.jpg']],
                ['votes' => 3, 'node' => ['id' => $this->gid('Anime', 2), 'title' => 'Recommended 2', 'imageUrl' => 'https://example.test/2.jpg']],
            ]]]]]);
        $this->graphQL('{ anime(by: {malId: 1}) { recommendations(first: 2) { edges { node { title } } } } }')
            ->assertJsonPath('data.anime.recommendations.edges.*.node.title', ['Recommended 3', 'Recommended 4']);
        $this->assertSame([], $this->requested);
    }

    public function test_recommendations_of_an_anime_my_anime_list_does_not_know_are_not_found(): void
    {
        $this->stored(99);
        $this->givenMyAnimeListServes([]);

        $this->graphQL('{ anime(by: {malId: 99}) { id recommendations { totalCount } } }')
            ->assertJsonPath('data.anime.id', $this->gid('Anime', 99))
            ->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND')
            ->assertJsonPath('errors.0.extensions.retryable', false);
    }

    public function test_first_out_of_range_is_a_validation_error(): void
    {
        $this->stored(1);
        foreach ([
            '{ topAnimes(first: 0) { edges { cursor } } }',
            '{ topAnimes(first: 101) { edges { cursor } } }',
            '{ animes(query: "naruto", first: 101) { edges { cursor } } }',
            '{ anime(by: {malId: 1}) { recommendations(first: 0) { totalCount } } }',
        ] as $query) {
            $this->graphQL($query)->assertJsonPath('errors.0.extensions.validation', fn ($validation) => array_keys($validation) === ['first']);
        }
    }
}

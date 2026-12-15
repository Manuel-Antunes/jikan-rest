<?php

namespace Tests\Integration\GraphQL;

use App\Jobs\FetchEpisodeSynopsis;
use App\Models\Anime;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\Concerns\UsesFakeMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/** episodeList of an Anime with 250 episodes: MyAnimeList pages of 100, 100 and 50. */
class AnimeEpisodeListTest extends IntegrationTestCase
{
    use MakesGraphQLRequests;
    use UsesFakeMyAnimeList;
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->searchIndexModelCleanupList = [Anime::class];
        Cache::flush();
        Anime::factory()->createOne(['mal_id' => 1, 'title' => 'Long runner', 'createdAt' => now(), 'modifiedAt' => now()]);
        $this->givenMyAnimeListServes([
            'episodes:1:1' => $this->jikanEpisodes(range(1, 100), 3),
            'episodes:1:2' => $this->jikanEpisodes(range(101, 200), 3),
            'episodes:1:3' => $this->jikanEpisodes(range(201, 250), 3),
        ]);
    }

    private function cursor(int $episode): string
    {
        return base64_encode("ep:{$episode}");
    }

    /** @return array{0: int[], 1: array} the numbers of the episodes, and the page info */
    private function list(string $arguments): array
    {
        $response = $this->graphQL("{ anime(by: {malId: 1}) { episodeList({$arguments}) {
            edges { cursor node { number } } pageInfo { hasNextPage hasPreviousPage startCursor endCursor } } } }");
        $list = $response->assertJsonMissingPath('errors')->json('data.anime.episodeList');
        foreach ($list['edges'] as $edge) {
            $this->assertSame($this->cursor($edge['node']['number']), $edge['cursor']);
        }

        return [array_column(array_column($list['edges'], 'node'), 'number'), $list['pageInfo']];
    }

    public function test_it_reads_forward_and_crawls_only_the_page_it_needs(): void
    {
        [$numbers, $pageInfo] = $this->list('first: 3');

        $this->assertSame([1, 2, 3], $numbers);
        $this->assertSame(['hasNextPage' => true, 'hasPreviousPage' => false, 'startCursor' => $this->cursor(1), 'endCursor' => $this->cursor(3)], $pageInfo);
        $this->assertSame(['episodes:1:1'], $this->requested);
    }

    public function test_it_continues_after_a_cursor_across_a_page_boundary(): void
    {
        [$numbers, $pageInfo] = $this->list('first: 3, after: "'.$this->cursor(99).'"');

        $this->assertSame([100, 101, 102], $numbers);
        $this->assertTrue($pageInfo['hasNextPage'] && $pageInfo['hasPreviousPage']);
        $this->assertSame(['episodes:1:1', 'episodes:1:2'], $this->requested);
    }

    public function test_the_end_of_the_list_has_no_next_page(): void
    {
        [$numbers, $pageInfo] = $this->list('first: 5, after: "'.$this->cursor(248).'"');

        $this->assertSame([249, 250], $numbers);
        $this->assertFalse($pageInfo['hasNextPage']);
        $this->assertSame([], $this->list('first: 5, after: "'.$this->cursor(250).'"')[0]);
    }

    public function test_it_reads_backward_from_the_end(): void
    {
        [$numbers, $pageInfo] = $this->list('last: 3');

        $this->assertSame([248, 249, 250], $numbers);
        $this->assertSame([false, true], [$pageInfo['hasNextPage'], $pageInfo['hasPreviousPage']]);
        $this->assertSame(['episodes:1:1', 'episodes:1:3'], $this->requested); // the middle page was not needed
    }

    public function test_it_reads_backward_from_a_cursor_across_a_page_boundary(): void
    {
        [$numbers, $pageInfo] = $this->list('last: 3, before: "'.$this->cursor(102).'"');

        $this->assertSame([99, 100, 101], $numbers);
        $this->assertTrue($pageInfo['hasNextPage'] && $pageInfo['hasPreviousPage']);
        $this->assertSame([], $this->list('last: 3, before: "'.$this->cursor(1).'"')[0]);
    }

    public function test_around_centres_the_page_on_the_episode(): void
    {
        [$numbers, $pageInfo] = $this->list('first: 5, around: 50');

        $this->assertSame([48, 49, 50, 51, 52], $numbers);
        $this->assertTrue($pageInfo['hasNextPage'] && $pageInfo['hasPreviousPage']);
        $this->assertSame(['episodes:1:1'], $this->requested);

        $this->assertSame([98, 99, 100, 101, 102], $this->list('first: 5, around: 100')[0]); // across the boundary
    }

    public function test_around_an_episode_near_the_start_opens_on_the_first_episode(): void
    {
        foreach ([0, 1, 2, 3] as $around) { // 0: a spoiler guard on its safest limit
            [$numbers, $pageInfo] = $this->list("first: 5, around: {$around}");
            $this->assertSame([1, 2, 3, 4, 5], $numbers, "around {$around}");
            $this->assertFalse($pageInfo['hasPreviousPage']);
        }
    }

    public function test_around_an_episode_near_or_past_the_end_ends_on_the_last_episode(): void
    {
        foreach ([249, 250, 251, 999] as $around) {
            [$numbers, $pageInfo] = $this->list("first: 5, around: {$around}");
            $this->assertSame([246, 247, 248, 249, 250], $numbers, "around {$around}");
            $this->assertSame([false, true], [$pageInfo['hasNextPage'], $pageInfo['hasPreviousPage']]);
        }
    }

    public function test_around_takes_precedence_over_the_other_arguments(): void
    {
        $this->assertSame([48, 49, 50], $this->list('first: 3, around: 49, after: "'.$this->cursor(200).'", last: 2')[0]);
    }

    public function test_the_total_count_is_asked_of_the_last_page_only_when_selected(): void
    {
        $this->graphQL('{ anime(by: {malId: 1}) { episodeList(first: 1) { totalCount } } }')
            ->assertJsonPath('data.anime.episodeList.totalCount', 250);
        $this->assertSame(['episodes:1:1', 'episodes:1:3'], $this->requested);
    }

    public function test_an_anime_without_episodes_has_an_empty_list(): void
    {
        $this->givenMyAnimeListServes(['episodes:1:1' => $this->jikanEpisodes([], 1)]);

        $this->graphQL('{ anime(by: {malId: 1}) { episodeList { totalCount edges { cursor } pageInfo { hasNextPage startCursor } } } }')
            ->assertExactJson(['data' => ['anime' => ['episodeList' => [
                'totalCount' => 0, 'edges' => [], 'pageInfo' => ['hasNextPage' => false, 'startCursor' => null],
            ]]]]);
    }

    public function test_the_fields_of_an_episode(): void
    {
        $this->graphQL('{ anime(by: {malId: 1}) { episodeList(first: 2) { edges { node { number title titleJapanese score aired filler recap } } } } }')
            ->assertJsonPath('data.anime.episodeList.edges.1.node', [
                'number' => 2, 'title' => 'Episode 2', 'titleJapanese' => null, 'score' => 4.5, 'aired' => null, 'filler' => true, 'recap' => false,
            ]);
    }

    public function test_a_source_without_the_anime_fails_the_field(): void
    {
        $this->givenMyAnimeListServes([]);

        $this->graphQL('{ anime(by: {malId: 1}) { title episodeList { edges { cursor } } } }')
            ->assertJsonPath('data.anime', ['title' => 'Long runner', 'episodeList' => null])
            ->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND')
            ->assertJsonPath('errors.0.path', ['anime', 'episodeList']);
    }

    public function test_the_synopsis_is_null_and_fetched_after_the_response_once_per_episode(): void
    {
        Bus::fake();
        $query = '{ anime(by: {malId: 1}) { episodeList(first: 3) { edges { node { number synopsis } } } } }';

        $this->graphQL($query)->assertJsonMissingPath('errors')->assertJsonPath('data.anime.episodeList.edges.0.node', ['number' => 1, 'synopsis' => null]);
        $this->graphQL($query)->assertJsonPath('data.anime.episodeList.edges.2.node.synopsis', null);

        Bus::assertDispatchedAfterResponse(FetchEpisodeSynopsis::class, 3); // 3 episodes, asked twice
    }

    public function test_asking_for_one_synopsis_schedules_exactly_one_job(): void
    {
        Bus::fake();

        $this->graphQL('{ anime(by: {malId: 1}) { episodeList(first: 1, after: "'.$this->cursor(6).'") { edges { node { number synopsis } } } } }')
            ->assertJsonPath('data.anime.episodeList.edges.0.node', ['number' => 7, 'synopsis' => null]);

        Bus::assertDispatchedAfterResponse(FetchEpisodeSynopsis::class, 1);
        Bus::assertDispatchedAfterResponse(FetchEpisodeSynopsis::class, fn (FetchEpisodeSynopsis $job) => (fn () => [$this->animeId, $this->number])->call($job) === [1, 7]);
    }

    public function test_the_synopsis_fetched_in_the_background_is_there_on_the_next_query(): void
    {
        $this->givenMyAnimeListServes([
            'episodes:1:1' => $this->jikanEpisodes(range(1, 100), 3),
            'episode:1:2' => $this->jikanEpisode(2, 'Spike meets Faye.'),
        ]);
        $query = '{ anime(by: {malId: 1}) { episodeList(first: 1, after: "'.$this->cursor(1).'") { edges { node { synopsis } } } } }';

        $this->graphQL($query)->assertJsonPath('data.anime.episodeList.edges.0.node.synopsis', null);
        $this->assertContains('episode:1:2', $this->requested); // the job ran once the response was sent
        $this->graphQL($query)->assertJsonPath('data.anime.episodeList.edges.0.node.synopsis', 'Spike meets Faye.');
        $this->assertSame(1, array_count_values($this->requested)['episode:1:2']);
    }

    public function test_the_synopsis_is_read_from_the_stored_documents_with_one_query(): void
    {
        Bus::fake();
        DB::table('anime_episodes')->insert([
            'request_hash' => 'anime:1:episodes:1', 'createdAt' => now(), 'modifiedAt' => now(), 'last_visible_page' => 1,
            'results' => [['mal_id' => 1, 'title' => 'One', 'filler' => false, 'recap' => false], ['mal_id' => 2, 'title' => 'Two', 'filler' => false, 'recap' => false]],
        ]);
        foreach ([1 => 'First.', 2 => null] as $number => $synopsis) {
            DB::table('anime_episode')->insert([
                'request_hash' => "anime:1:episode:{$number}", 'createdAt' => now(), 'modifiedAt' => now(), 'mal_id' => $number, 'synopsis' => $synopsis,
            ]);
        }

        $queries = $this->countMongoQueries(fn () => $this->graphQL('{ anime(by: {malId: 1}) { episodeList(first: 2) { edges { node { synopsis } } } } }')
            ->assertJsonPath('data.anime.episodeList.edges.0.node.synopsis', 'First.')
            ->assertJsonPath('data.anime.episodeList.edges.1.node.synopsis', null));

        $this->assertSame(3, $queries); // the anime, the episode page, and the synopsis documents of both episodes in one
        Bus::assertNothingDispatched(); // a document with no synopsis is final: it is not fetched again
    }
}

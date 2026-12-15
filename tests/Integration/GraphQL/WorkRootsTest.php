<?php

namespace Tests\Integration\GraphQL;

use App\Models\Anime;
use App\Models\CachedDocument;
use App\Models\Manga;
use App\Providers\SourceHeartbeatProvider;
use Illuminate\Support\Facades\Cache;
use Jikan\Exception\BadResponseException;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\Concerns\UsesFakeWorkMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/** Query.animes, mangas, topAnimes, topMangas, randomAnime and randomManga: MyAnimeList or the local catalog, and which. */
class WorkRootsTest extends IntegrationTestCase
{
    use MakesGraphQLRequests;
    use UsesFakeWorkMyAnimeList;
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    private const PAGE = 'edges { cursor node { id title } } pageInfo { hasNextPage } totalCount';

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
        $this->searchIndexModelCleanupList = [Anime::class, Manga::class];
        Cache::flush();
        $this->forgetSourceHealth();
    }

    private function anime(int $id, array $attributes = []): void
    {
        Anime::factory()->createOne(['mal_id' => $id, 'title' => "Local {$id}", 'type' => 'TV', 'status' => 'Finished Airing', 'rating' => 'PG-13 - Teens 13 or older', 'genres' => [], 'explicit_genres' => [], 'demographics' => [], 'score' => 7.0, 'createdAt' => now(), 'modifiedAt' => now(), ...$attributes]);
    }

    private function manga(int $id, array $attributes = []): void
    {
        Manga::factory()->createOne(['mal_id' => $id, 'title' => "Local {$id}", 'type' => 'Manga', 'status' => 'Finished', 'genres' => [], 'explicit_genres' => [], 'demographics' => [], 'score' => 7.0, 'createdAt' => now(), 'modifiedAt' => now(), ...$attributes]);
    }

    /** The titles of the stored works the test made (the pages of MyAnimeList it served are stored too). */
    private function locals(array $titles): array
    {
        return array_values(array_filter($titles, fn (string $title): bool => str_starts_with($title, 'Local')));
    }

    public function test_animes_with_arguments_my_anime_list_has_are_answered_by_its_advanced_search_in_its_order(): void
    {
        $this->anime(1, ['title' => 'Local only']);
        $this->givenMalServes(['getAnimeSearch' => $this->malPage('anime', [30, 10, 20])]);
        $query = '{ animes(query: "  Naruto ", type: TV, status: COMPLETE, rating: PG13, score: 8, genres: [2, 1], producers: [7],
            startDate: "2020-03-04", endDate: "2021-05-06", orderBy: SCORE, sort: DESC, letter: null, first: 10) { '.self::PAGE.' } }';

        $this->graphQL($query)
            ->assertJsonMissingPath('errors')
            ->assertJsonPath('data.animes.edges.*.node.title', ['Found 30', 'Found 10', 'Found 20'])
            ->assertJsonPath('data.animes.edges.0.node.id', $this->globalId('Anime', 30))
            ->assertJsonPath('data.animes.totalCount', 3);
        $this->assertSame(['getAnimeSearch anime.php?q=naruto&type=1&score=8&status=2&p=7&r=3&sd=4&sm=3&sy=2020&ed=6&em=5&ey=2021&gx=0&o=3&w=1&genre[]=1&genre[]=2&c[]=a&c[]=b&c[]=c&c[]=f&c[]=d&c[]=e&c[]=g'], $this->malRequests);

        $this->graphQL($query)->assertJsonCount(3, 'data.animes.edges');
        $this->assertCount(1, $this->malRequests, 'the page is stored under a key of the arguments');
        $this->assertTrue(Anime::query()->where('mal_id', 10)->first()->summary_only);
    }

    public function test_a_search_text_alone_shares_the_key_of_the_feed_of_a_text(): void
    {
        $this->givenMalServes(['getAnimeSearch' => $this->malPage('anime', [1])]);

        $this->graphQL('{ animes(query: "Naruto") { edges { node { id } } } }');
        $this->graphQL('{ animes(query: " naruto  ") { edges { node { id } } } }');
        $this->assertCount(1, $this->malRequests);
        $this->assertNotNull(CachedDocument::in('catalog_feeds')->where('request_hash', 'anime:search:'.sha1('naruto').':1')->first());
    }

    public function test_animes_with_an_argument_my_anime_list_lacks_are_answered_by_the_local_catalog_with_the_rest_semantics(): void
    {
        $this->anime(1, ['score' => 6.0]);
        $this->anime(2, ['score' => 8.0, 'type' => 'Movie']);
        $this->anime(3, ['score' => 9.0]);
        $this->anime(4, ['score' => 9.5, 'approved' => false]);
        $this->givenMalServes(['getAnimeSearch' => $this->malPage('anime', [99])]);

        $this->graphQL('{ animes(minScore: 7, first: 5) { '.self::PAGE.' } }')
            ->assertJsonPath('data.animes.edges.*.node.title', ['Local 2', 'Local 3'])
            ->assertJsonPath('data.animes.edges.0.cursor', base64_encode('offset:1'))
            ->assertJsonPath('data.animes.pageInfo.hasNextPage', false);
        $this->graphQL('{ animes(minScore: 7, type: TV) { edges { node { title } } } }')->assertJsonPath('data.animes.edges.*.node.title', ['Local 3']);
        $this->graphQL('{ animes(unapproved: true, orderBy: SCORE, sort: DESC, first: 1) { edges { node { title } } pageInfo { hasNextPage } } }')
            ->assertJsonPath('data.animes.edges.*.node.title', ['Local 4'])
            ->assertJsonPath('data.animes.pageInfo.hasNextPage', true);
        $this->graphQL('{ animes(minScore: 7, first: 1, after: "'.base64_encode('offset:1').'") { edges { node { title } } } }')->assertJsonPath('data.animes.edges.*.node.title', ['Local 3']);
        $this->assertSame([], $this->malRequests, 'no argument MyAnimeList lacks ever reaches it');
    }

    public function test_one_argument_my_anime_list_lacks_sends_the_whole_search_to_the_local_catalog(): void
    {
        $this->anime(1, ['title' => 'Cowboy Bebop', 'score' => 8.0]);
        $this->anime(2, ['title' => 'Cowboy Other', 'score' => 5.0]);
        $this->givenMalServes(['getAnimeSearch' => $this->malPage('anime', [99])]);

        // the text alone is MyAnimeList's...
        $this->graphQL('{ animes(query: "bebop") { edges { node { title } } } }')->assertJsonPath('data.animes.edges.*.node.title', ['Found 99']);
        $this->assertCount(1, $this->malRequests);

        // ...with a minimum score it is not, and the search engine answers
        $this->graphQL('{ animes(query: "cowboy", minScore: 7) { edges { node { title } } } }')->assertJsonPath('data.animes.edges.*.node.title', ['Cowboy Bebop']);
        // genres and genresExclude are one list and a flag for MyAnimeList
        $this->graphQL('{ animes(genres: [1], genresExclude: [2]) { edges { node { title } } } }')->assertJsonMissingPath('errors');
        // two producers, an orderBy it cannot sort by, a query it refuses
        $this->graphQL('{ animes(producers: [1, 2]) { edges { node { id } } } }')->assertJsonMissingPath('errors');
        $this->graphQL('{ animes(orderBy: POPULARITY) { edges { node { id } } } }')->assertJsonMissingPath('errors');
        $this->graphQL('{ animes(query: "ob") { edges { node { id } } } }')->assertJsonMissingPath('errors');
        $this->graphQL('{ animes(sfw: true) { edges { node { id } } } }')->assertJsonMissingPath('errors');
        $this->assertCount(1, $this->malRequests);
    }

    public function test_animes_fall_back_to_the_local_catalog_when_my_anime_list_has_nothing_or_is_unavailable(): void
    {
        $this->anime(1, ['title' => 'Cowboy Bebop']);
        $this->givenMalServes(['getAnimeSearch' => new BadResponseException('Too many requests', 429)]);

        $this->graphQL('{ animes(query: "bebop") { edges { node { title } } } }')->assertJsonPath('data.animes.edges.*.node.title', ['Cowboy Bebop']);
        $this->graphQL('{ animes(type: TV) { edges { node { title } } } }')->assertJsonPath('data.animes.edges.*.node.title', ['Cowboy Bebop']);
        $this->assertCount(2, $this->malRequests);
    }

    public function test_the_rest_validations_that_the_schema_cannot_say_are_validation_errors(): void
    {
        $this->givenMalServes([]);

        foreach ([
            'animes(query: "a", letter: "b")' => 'letter',
            'animes(letter: "ab")' => 'letter',
            'animes(score: 8, minScore: 5)' => 'score',
            'animes(score: 10)' => 'score',
            'animes(minScore: 9, maxScore: 3)' => 'minScore',
            'mangas(startDate: "2021-01-01", endDate: "2020-01-01")' => 'startDate',
        ] as $field => $argument) {
            $this->graphQL("{ {$field} { edges { cursor } } }")->assertJsonPath('errors.0.extensions.validation', fn ($validation) => array_keys($validation) === [$argument]);
        }
        $this->assertSame([], $this->malRequests);
    }

    public function test_mangas_follow_the_same_two_routes(): void
    {
        $this->manga(1, ['title' => 'Berserk Local', 'serializations' => [['mal_id' => 83, 'type' => 'manga', 'name' => 'M', 'url' => 'u']]]);
        $this->manga(2, ['serializations' => [['mal_id' => 84, 'type' => 'manga', 'name' => 'N', 'url' => 'u']]]);
        $this->manga(3, ['serializations' => [['mal_id' => 85, 'type' => 'manga', 'name' => 'O', 'url' => 'u']]]);
        $this->givenMalServes(['getMangaSearch' => $this->malPage('manga', [5, 6])]);

        $this->graphQL('{ mangas(query: "berserk", type: LIGHTNOVEL, status: HIATUS, magazines: [83], orderBy: CHAPTERS, sort: ASC, genresExclude: [12]) { '.self::PAGE.' } }')
            ->assertJsonPath('data.mangas.edges.*.node.title', ['Found 5', 'Found 6'])
            ->assertJsonPath('data.mangas.edges.0.node.id', $this->globalId('Manga', 5));
        $this->assertSame(['getMangaSearch manga.php?q=berserk&type=2&score=0&status=4&mid=83&sd=0&sm=0&sy=0&ed=0&em=0&ey=0&gx=1&o=6&w=0&genre[]=12&c[]=a&c[]=b&c[]=c&c[]=f&c[]=d&c[]=e&c[]=g'], $this->malRequests);

        $this->graphQL('{ mangas(magazines: [83, 84], maxScore: 9) { edges { node { title } } } }')->assertJsonPath('data.mangas.edges.*.node.title', ['Berserk Local', 'Local 2']);
        $this->graphQL('{ mangas(magazines: [83, 84]) { edges { node { title } } } }')->assertJsonPath('data.mangas.edges.*.node.title', ['Berserk Local', 'Local 2']);
        $this->assertCount(1, $this->malRequests);
    }

    public function test_the_top_is_my_anime_lists_with_one_type_or_filter_and_the_local_score_order_otherwise(): void
    {
        $this->anime(1, ['score' => 7.0]);
        $this->anime(2, ['score' => 9.0]);
        $this->anime(3, ['score' => 8.0, 'type' => 'Movie']);
        $this->givenMalServes(['getTopAnime' => $this->malPage('anime', [5, 4], prefix: 'Top')]);

        $this->graphQL('{ topAnimes(first: 2) { '.self::PAGE.' } }')->assertJsonPath('data.topAnimes.edges.*.node.title', ['Top 5', 'Top 4']);
        $this->graphQL('{ topAnimes(filter: AIRING) { edges { node { title } } } }')->assertJsonCount(2, 'data.topAnimes.edges');
        $this->graphQL('{ topAnimes(type: MOVIE) { edges { node { title } } } }')->assertJsonCount(2, 'data.topAnimes.edges');
        $this->assertSame(['getTopAnime topanime.php?limit=0', 'getTopAnime topanime.php?limit=0&type=airing', 'getTopAnime topanime.php?limit=0&type=movie'], $this->malRequests);

        // both a type and a filter, a rating, sfw, or a type its top has no page for: the local catalog, by score
        foreach (['type: TV, filter: BY_POPULARITY', 'rating: PG13', 'sfw: true', 'type: CM'] as $arguments) {
            $this->graphQL("{ topAnimes({$arguments}) { edges { node { title } } } }")->assertJsonMissingPath('errors');
        }
        $this->assertCount(3, $this->malRequests);
        $this->graphQL('{ topAnimes(type: MOVIE, filter: UPCOMING) { edges { node { title } } } }')->assertJsonPath('data.topAnimes.edges', []);
        $this->graphQL('{ topAnimes(sfw: true) { edges { node { title } } } }')->assertJsonPath('data.topAnimes.edges.*.node.title', fn (array $titles) => $this->locals($titles) === ['Local 2', 'Local 3', 'Local 1']);
        $this->graphQL('{ topAnimes(sfw: true, type: MOVIE) { edges { node { title } } } }')->assertJsonPath('data.topAnimes.edges.*.node.title', ['Local 3']);
    }

    public function test_the_top_of_mangas_and_its_fallback(): void
    {
        $this->manga(1, ['score' => 7.0, 'publishing' => true, 'members' => 5]);
        $this->manga(2, ['score' => 9.0, 'publishing' => false, 'members' => 50]);
        $this->givenMalServes(['getTopManga' => fn ($request) => str_contains($request->getPath(), 'type=novels') ? new BadResponseException('Unavailable', 503) : $this->malPage('manga', [8, 9], prefix: 'Top')]);

        $this->graphQL('{ topMangas { edges { node { title } } } }')->assertJsonPath('data.topMangas.edges.*.node.title', ['Top 8', 'Top 9']);
        $this->graphQL('{ topMangas(filter: FAVORITE) { edges { node { title } } } }')->assertJsonPath('data.topMangas.edges.*.node.title', ['Top 8', 'Top 9']);
        $this->graphQL('{ topMangas(type: NOVEL) { edges { node { title } } } }')->assertJsonPath('data.topMangas.edges.*.node.title', []);
        $this->assertSame(['getTopManga topmanga.php?limit=0', 'getTopManga topmanga.php?limit=0&type=favorite', 'getTopManga topmanga.php?limit=0&type=novels'], $this->malRequests);

        // PUBLISHING has no top of MyAnimeList
        $this->graphQL('{ topMangas(filter: PUBLISHING) { edges { node { title } } } }')->assertJsonPath('data.topMangas.edges.*.node.title', ['Local 1']);
        $this->graphQL('{ topMangas(filter: BY_POPULARITY, type: MANGA) { edges { node { title } } } }')->assertJsonPath('data.topMangas.edges.*.node.title', fn (array $titles) => $this->locals($titles) === ['Local 2', 'Local 1']);
        $this->assertCount(3, $this->malRequests);
    }

    public function test_random_is_a_stored_work_and_null_when_the_catalog_is_empty(): void
    {
        $this->givenMalServes([]);
        $this->graphQL('{ randomAnime { id } randomManga { id } }')->assertExactJson(['data' => ['randomAnime' => null, 'randomManga' => null]]);

        $this->anime(1);
        $this->manga(2);
        $this->anime(3, ['rating' => 'Rx - Hentai']);
        $this->graphQL('{ randomManga(sfw: true) { id title } }')->assertExactJson(['data' => ['randomManga' => ['id' => $this->globalId('Manga', 2), 'title' => 'Local 2']]]);
        $this->graphQL('{ randomAnime(sfw: true) { id } }')->assertJsonPath('data.randomAnime.id', fn ($id) => in_array($id, [$this->globalId('Anime', 1)], true));
    }
}

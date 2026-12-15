<?php

namespace Tests\Integration\GraphQL;

use App\Models\Anime;
use App\Models\CachedDocument;
use App\Providers\SourceHeartbeatProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\Concerns\UsesFakeWorkMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/** The fields of an Anime that G1 added: each one a document of MyAnimeList under the key REST uses, batched per level. */
class AnimeWorkFieldsTest extends IntegrationTestCase
{
    use MakesGraphQLRequests;
    use UsesFakeWorkMyAnimeList;
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    private const STATS = ['watching' => 10, 'completed' => 20, 'on_hold' => 3, 'dropped' => 4, 'plan_to_watch' => 5, 'total' => 42, 'scores' => [['score' => 10, 'votes' => 7, 'percentage' => 35.5]]];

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
        // the truncation of UsesSyntheticMongoDbTransaction does not know anime_videos_episodes
        DB::table('anime_videos_episodes')->truncate();
    }

    private function stored(int $id, array $attributes = []): void
    {
        Anime::factory()->createOne(['mal_id' => $id, 'title' => "Stored {$id}", 'createdAt' => now(), 'modifiedAt' => now(), ...$attributes]);
    }

    private function review(int $id): array
    {
        return ['mal_id' => $id, 'url' => "https://myanimelist.net/reviews.php?id={$id}", 'type' => 'anime', 'date' => '2024-01-01T00:00:00+00:00', 'review' => "Review {$id}", 'score' => 9, 'tags' => [], 'is_spoiler' => false, 'is_preliminary' => false, 'user' => ['username' => 'someone', 'url' => 'https://myanimelist.net/profile/someone']];
    }

    private function entities(array $ids, string $selection): string
    {
        $representations = implode(',', array_map(fn (int $id) => "{__typename: \"Anime\", malId: {$id}}", $ids));

        return "{ _entities(representations: [{$representations}]) { ... on Anime { {$selection} } } }";
    }

    public function test_statistics_map_watching_and_plan_to_watch_and_are_stored_under_the_rest_key(): void
    {
        $this->stored(1);
        $this->givenMalServes(['getAnimeStats' => self::STATS]);
        $query = '{ anime(by: {malId: 1}) { statistics { inProgress completed onHold dropped planned total scores { score votes percentage } } } }';

        $this->graphQL($query)->assertExactJson(['data' => ['anime' => ['statistics' => [
            'inProgress' => 10, 'completed' => 20, 'onHold' => 3, 'dropped' => 4, 'planned' => 5, 'total' => 42,
            'scores' => [['score' => 10, 'votes' => 7, 'percentage' => 35.5]],
        ]]]]);
        $this->graphQL($query)->assertJsonPath('data.anime.statistics.total', 42);

        $this->assertSame(['getAnimeStats anime/1/jikan/stats'], $this->malRequests, 'once: the second read is the stored document');
        $this->assertNotNull(CachedDocument::in('anime_stats')->where('request_hash', 'anime:1:stats')->first());
    }

    public function test_titles_external_links_and_streaming_come_from_the_anime_document_and_more_info_from_its_own(): void
    {
        $this->stored(1, [
            'titles' => [['type' => 'Default', 'title' => 'Cowboy Bebop'], ['type' => 'Japanese', 'title' => 'カウボーイビバップ']],
            'external_links' => [['name' => 'Official Site', 'url' => 'https://example.test/bebop']],
            'streaming_links' => [['name' => 'Crunchyroll', 'url' => 'https://example.test/cr']],
        ]);
        $this->stored(2, ['titles' => null, 'external_links' => null, 'streaming_links' => null]);
        $this->givenMalServes(['getAnimeMoreInfo' => 'Adapted from a thing.']);

        $this->graphQL('{ anime(by: {malId: 1}) { titles { type title } externalLinks { name url } streaming { name url } moreInfo } }')
            ->assertExactJson(['data' => ['anime' => [
                'titles' => [['type' => 'Default', 'title' => 'Cowboy Bebop'], ['type' => 'Japanese', 'title' => 'カウボーイビバップ']],
                'externalLinks' => [['name' => 'Official Site', 'url' => 'https://example.test/bebop']],
                'streaming' => [['name' => 'Crunchyroll', 'url' => 'https://example.test/cr']],
                'moreInfo' => 'Adapted from a thing.',
            ]]]);
        $this->assertSame(['getAnimeMoreInfo anime/1/_/moreinfo'], $this->malRequests);

        $this->graphQL('{ anime(by: {malId: 2}) { titles { title } externalLinks { name } streaming { name } } }')
            ->assertExactJson(['data' => ['anime' => ['titles' => [], 'externalLinks' => null, 'streaming' => null]]]);
    }

    public function test_reviews_default_to_no_spoilers_and_preliminary_and_every_variant_has_its_own_document(): void
    {
        $this->stored(1);
        $this->givenMalServes(['getAnimeReviews' => fn ($request) => $this->malResults(str_contains($request->getPath(), 'spoiler=on') ? [$this->review(9)] : [$this->review(5), $this->review(6)])]);

        $this->graphQL('{ anime(by: {malId: 1}) { reviews { totalCount pageInfo { hasNextPage } edges { node { malId url score } } } } }')
            ->assertExactJson(['data' => ['anime' => ['reviews' => [
                'totalCount' => 2,
                'pageInfo' => ['hasNextPage' => false],
                'edges' => [
                    ['node' => ['malId' => 5, 'url' => 'https://myanimelist.net/reviews.php?id=5', 'score' => 9]],
                    ['node' => ['malId' => 6, 'url' => 'https://myanimelist.net/reviews.php?id=6', 'score' => 9]],
                ],
            ]]]]);
        $this->graphQL('{ anime(by: {malId: 1}) { reviews(spoilers: true, preliminary: false) { edges { node { malId } } } } }')
            ->assertJsonPath('data.anime.reviews.edges.*.node.malId', [9]);

        $this->assertSame([
            'getAnimeReviews anime/1/jikan/reviews?spoiler=off&preliminary=on&sort=mostVoted&p=1',
            'getAnimeReviews anime/1/jikan/reviews?spoiler=on&preliminary=off&sort=mostVoted&p=1',
        ], $this->malRequests);
        $this->assertNotNull(CachedDocument::in('anime_reviews')->where('request_hash', 'anime:1:reviews:1:mostVoted:0:1')->first(), 'the key REST uses');
    }

    public function test_a_connection_reads_the_next_pages_of_my_anime_list_only_when_first_and_after_reach_them(): void
    {
        $this->stored(1);
        $this->givenMalServes(['getNewsList' => fn ($request) => str_contains($request->getPath(), 'p=2')
            ? $this->malResults([['mal_id' => 14, 'url' => 'https://example.test/n/14', 'title' => 'News 14'], ['mal_id' => 15, 'url' => 'https://example.test/n/15', 'title' => 'News 15']])
            : $this->malResults(array_map(fn (int $id) => ['mal_id' => $id, 'url' => "https://example.test/n/{$id}", 'title' => "News {$id}"], [11, 12, 13]), hasNextPage: true)]);
        $page = fn (int $first, ?string $after = null) => '{ anime(by: {malId: 1}) { news(first: '.$first.($after ? ', after: "'.$after.'"' : '').') { totalCount pageInfo { hasNextPage hasPreviousPage endCursor } edges { cursor node { malId title } } } } }';

        $this->graphQL($page(2))
            ->assertJsonPath('data.anime.news.edges.*.node.malId', [11, 12])
            ->assertJsonPath('data.anime.news.pageInfo.hasNextPage', true)
            ->assertJsonPath('data.anime.news.totalCount', null);
        $this->assertSame(['getNewsList anime/1/_/news?p=1'], $this->malRequests, 'the first page is enough');

        $cursor = base64_encode('offset:2');
        $this->graphQL($page(10, $cursor))
            ->assertJsonPath('data.anime.news.edges.*.node.malId', [13, 14, 15])
            ->assertJsonPath('data.anime.news.edges.0.cursor', base64_encode('offset:3'))
            ->assertJsonPath('data.anime.news.pageInfo', ['hasNextPage' => false, 'hasPreviousPage' => true, 'endCursor' => base64_encode('offset:5')])
            ->assertJsonPath('data.anime.news.totalCount', 5);
        $this->assertSame(['getNewsList anime/1/_/news?p=1', 'getNewsList anime/1/_/news?p=2'], $this->malRequests);
    }

    public function test_user_updates_are_a_connection_of_the_recent_changes(): void
    {
        $this->stored(1);
        $this->givenMalServes(['getAnimeRecentlyUpdatedByUsers' => $this->malResults([
            ['user' => ['username' => 'a', 'url' => 'https://myanimelist.net/profile/a'], 'score' => 8, 'status' => 'Watching', 'episodes_seen' => 3, 'episodes_total' => 12, 'date' => '2024-01-01T00:00:00+00:00'],
        ])]);

        $this->graphQL('{ anime(by: {malId: 1}) { userUpdates { totalCount edges { node { score status } } } } }')
            ->assertExactJson(['data' => ['anime' => ['userUpdates' => ['totalCount' => 1, 'edges' => [['node' => ['score' => 8, 'status' => 'Watching']]]]]]]);
        $this->assertNotNull(CachedDocument::in('anime_userupdates')->where('request_hash', 'anime:1:userupdates:1')->first());
    }

    public function test_forum_topics_follow_the_filter_and_a_chapter_filter_is_not_an_anime_one(): void
    {
        $this->stored(1);
        $this->givenMalServes(['getAnimeForum' => fn ($request) => [['mal_id' => str_contains($request->getPath(), 'episode') ? 2 : 1, 'url' => 'https://myanimelist.net/forum/?topicid=1', 'title' => 'Topic', 'comments' => 3]]]);

        $this->graphQL('{ anime(by: {malId: 1}) { all: forumTopics { malId title comments } episodes: forumTopics(filter: EPISODE) { malId } } }')
            ->assertExactJson(['data' => ['anime' => ['all' => [['malId' => 1, 'title' => 'Topic', 'comments' => 3]], 'episodes' => [['malId' => 2]]]]]);
        $this->assertNotNull(CachedDocument::in('anime_forum')->where('request_hash', 'anime:1:forum:episode')->first());

        $this->graphQL('{ anime(by: {malId: 1}) { forumTopics(filter: CHAPTER) { malId } } }')
            ->assertJsonPath('data.anime.forumTopics', null)
            ->assertJsonPath('errors.0.path', ['anime', 'forumTopics']);
    }

    public function test_staff_are_people_with_their_positions_read_from_the_characters_document(): void
    {
        $this->stored(1);
        $person = fn (int $id, string $name) => ['mal_id' => $id, 'url' => "https://myanimelist.net/people/{$id}", 'name' => $name, 'images' => ['jpg' => ['image_url' => "https://example.test/{$id}.jpg"]]];
        $this->givenMalServes(['getAnimeCharactersAndStaff' => ['characters' => [], 'staff' => [
            ['person' => $person(50, 'Director San'), 'positions' => ['Director', 'Script']],
            ['person' => $person(51, 'Music San'), 'positions' => ['Music']],
            ['person' => $person(52, 'Art San'), 'positions' => []],
        ]]]);

        $this->graphQL('{ anime(by: {malId: 1}) { staff(first: 2) { totalCount pageInfo { hasNextPage } edges { positions node { id name url images { jpg { image } } } } } characters { totalCount } } }')
            ->assertJsonPath('data.anime.staff.totalCount', 3)
            ->assertJsonPath('data.anime.staff.pageInfo.hasNextPage', true)
            ->assertJsonPath('data.anime.staff.edges.0', ['positions' => ['Director', 'Script'], 'node' => [
                'id' => $this->globalId('Person', 50), 'name' => 'Director San', 'url' => 'https://myanimelist.net/people/50', 'images' => ['jpg' => ['image' => 'https://example.test/50.jpg']],
            ]])
            ->assertJsonPath('data.anime.staff.edges.1.positions', ['Music'])
            ->assertJsonPath('data.anime.characters.totalCount', 0);
        $this->assertCount(1, $this->malRequestsOf('getAnimeCharactersAndStaff'), 'characters and staff are one document');
    }

    public function test_videos_hold_promos_and_music_videos_and_page_the_episodes_apart(): void
    {
        $this->stored(1);
        $trailer = ['youtube_id' => 'abc', 'url' => 'https://youtu.be/abc', 'embed_url' => 'https://www.youtube.com/embed/abc', 'images' => []];
        $episode = fn (int $n) => ['mal_id' => $n, 'title' => "Bebop {$n}", 'episode' => "Episode {$n}", 'url' => "https://myanimelist.net/anime/1/_/episode/{$n}", 'images' => ['jpg' => ['image_url' => "https://example.test/e{$n}.jpg"]]];
        $this->givenMalServes([
            'getAnimeVideos' => ['promo' => [['title' => 'PV 1', 'trailer' => $trailer]], 'episodes' => [], 'music_videos' => [['title' => 'OP', 'video' => $trailer, 'meta' => ['title' => 'Tank!', 'author' => 'Seatbelts']]]],
            'getAnimeVideosEpisodes' => fn ($request) => $this->malResults(str_contains($request->getPath(), 'p=2') ? [$episode(3)] : [$episode(1), $episode(2)], hasNextPage: ! str_contains($request->getPath(), 'p=2')),
        ]);

        $this->graphQL('{ anime(by: {malId: 1}) { videos {
            promos { title trailer { youtubeId url embedUrl } }
            musicVideos { title songTitle performer video { youtubeId } }
        } } }')->assertExactJson(['data' => ['anime' => ['videos' => [
            'promos' => [['title' => 'PV 1', 'trailer' => ['youtubeId' => 'abc', 'url' => 'https://youtu.be/abc', 'embedUrl' => 'https://www.youtube.com/embed/abc']]],
            'musicVideos' => [['title' => 'OP', 'songTitle' => 'Tank!', 'performer' => 'Seatbelts', 'video' => ['youtubeId' => 'abc']]],
        ]]]]);
        $this->assertSame(['getAnimeVideos anime/1/_/video'], $this->malRequests, 'the episodes are not asked for unless selected');

        $this->graphQL('{ anime(by: {malId: 1}) { videos { episodes(first: 3) { totalCount edges { node { number title label url images { jpg { image } } } } } } } }')
            ->assertJsonPath('data.anime.videos.episodes.totalCount', 3)
            ->assertJsonPath('data.anime.videos.episodes.edges.2.node', ['number' => 3, 'title' => 'Bebop 3', 'label' => 'Episode 3', 'url' => 'https://myanimelist.net/anime/1/_/episode/3', 'images' => ['jpg' => ['image' => 'https://example.test/e3.jpg']]]);
        $this->assertNotNull(CachedDocument::in('anime_videos_episodes')->where('request_hash', 'anime:1:videos:episodes:2')->first());
    }

    public function test_a_document_my_anime_list_does_not_have_is_not_found_on_its_own_field_only(): void
    {
        $this->stored(1);
        $this->givenMalServes(['getAnimeMoreInfo' => 'Info']);

        $this->graphQL('{ anime(by: {malId: 1}) { title moreInfo statistics { total } staff { totalCount } videos { promos { title } } } }')
            ->assertJsonPath('data.anime.title', 'Stored 1')
            ->assertJsonPath('data.anime.moreInfo', 'Info')
            ->assertJsonPath('data.anime.statistics', null)
            ->assertJsonPath('data.anime.staff', null)
            ->assertJsonPath('data.anime.videos', null)
            ->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND')
            ->assertJsonPath('errors.0.extensions.retryable', false)
            ->assertJsonCount(3, 'errors');
    }

    public function test_a_list_of_animes_reads_each_document_with_one_query_and_crawls_only_the_missing_ones(): void
    {
        $this->givenMalServes([
            'getAnimeStats' => self::STATS,
            'getNewsList' => $this->malResults([['mal_id' => 1, 'url' => 'https://example.test/n', 'title' => 'N']]),
        ]);
        $this->storedDocument('anime_stats', 'anime:2:stats', self::STATS);
        $query = $this->entities([1, 2, 3], 'malId statistics { total } news { totalCount }');

        $this->graphQL($query)
            ->assertJsonMissingPath('errors')
            ->assertJsonPath('data._entities.*.statistics.total', [42, 42, 42])
            ->assertJsonPath('data._entities.*.news.totalCount', [1, 1, 1]);
        $this->assertCount(2, $this->malRequestsOf('getAnimeStats'), 'the stored one is not asked for');
        $this->assertCount(3, $this->malRequestsOf('getNewsList'));

        $this->assertSame(1, $this->mongoReads('anime_stats', fn () => $this->graphQL($query)), 'one read of the three animes');
        $this->assertSame(1, $this->mongoReads('anime_news', fn () => $this->graphQL($query)));
        $this->assertCount(5, $this->malRequests, 'nothing was asked again');
    }
}

<?php

namespace Tests\Integration\GraphQL;

use App\Models\CachedDocument;
use App\Models\Club;
use App\Models\Profile;
use Illuminate\Support\Facades\Cache;
use Jikan\Exception\BadResponseException;
use Jikan\MyAnimeList\MalClient;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\Concerns\UsesFakeCommunity;
use Tests\Concerns\UsesFakeMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/** The roots of the community: clubs, members, reviews, recommendations and the watch page. */
class CommunityRootsTest extends IntegrationTestCase
{
    use MakesGraphQLRequests;
    use UsesFakeCommunity;
    use UsesFakeMyAnimeList;
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->searchIndexModelCleanupList = [Club::class, Profile::class];
        Cache::flush();
    }

    private function cursor(int $offset): string
    {
        return base64_encode("offset:{$offset}");
    }

    private function club(int $id, array $attributes = []): void
    {
        Club::factory()->createOne(['mal_id' => $id, 'name' => "Club {$id}", 'category' => 'Anime', 'access' => 'public', 'members' => $id * 10, 'createdAt' => now(), 'modifiedAt' => now(), ...$attributes]);
    }

    public function test_a_club_is_crawled_once_and_answers_its_fields_and_its_parts(): void
    {
        $this->givenMyAnimeListCommunity([
            'club:7' => $this->jikanClub(7, 'Seven'),
            'members:7:1' => $this->jikanClubMembers(['ann', 'bob'], hasNextPage: true),
            'members:7:2' => $this->jikanClubMembers(['cid']),
        ]);

        $this->graphQL('{ club(by: {malId: 7}) { id malId name url images { jpg { image } } memberCount category created access
            staff { id username url } relations { animes { id title } mangas { id title } characters { id name } }
            members(first: 2) { totalCount edges { node { username url images { jpg { image } } } } pageInfo { hasNextPage } } } }')
            ->assertExactJson(['data' => ['club' => [
                'id' => $this->gid('Club', 7), 'malId' => 7, 'name' => 'Seven', 'url' => 'https://myanimelist.net/clubs.php?cid=7',
                'images' => ['jpg' => ['image' => 'https://cdn.myanimelist.net/images/clubs/7.jpg']], 'memberCount' => 1234, 'category' => 'Anime', 'created' => '2012-06-07 00:00:00', 'access' => 'public',
                'staff' => [['id' => $this->gid('MyAnimeListUser', 'boss'), 'username' => 'boss', 'url' => 'https://myanimelist.net/profile/boss']],
                'relations' => [
                    'animes' => [['id' => $this->gid('Anime', 9), 'title' => 'Club anime']], 'mangas' => [['id' => $this->gid('Manga', 8), 'title' => 'Club manga']],
                    'characters' => [['id' => $this->gid('Character', 7), 'name' => 'Club character']],
                ],
                'members' => [
                    'totalCount' => null, 'pageInfo' => ['hasNextPage' => true],
                    'edges' => [
                        ['node' => ['username' => 'ann', 'url' => 'https://myanimelist.net/profile/ann', 'images' => ['jpg' => ['image' => 'https://cdn.myanimelist.net/images/userimages/ann.jpg']]]],
                        ['node' => ['username' => 'bob', 'url' => 'https://myanimelist.net/profile/bob', 'images' => ['jpg' => ['image' => 'https://cdn.myanimelist.net/images/userimages/bob.jpg']]]],
                    ],
                ],
            ]]]);
        $this->assertSame(['club:7', 'members:7:1'], $this->requested);

        $this->graphQL('{ club(by: {id: "'.$this->gid('Club', 7).'"}) { members(first: 5, after: "'.$this->cursor(2).'") { totalCount edges { node { username } } } } }')
            ->assertJsonPath('data.club.members', ['totalCount' => 3, 'edges' => [['node' => ['username' => 'cid']]]]);
        $this->assertSame(['club:7', 'members:7:1', 'members:7:2'], $this->requested);
    }

    public function test_the_members_of_a_club_do_not_crawl_the_club(): void
    {
        $this->givenMyAnimeListCommunity(['members:7:1' => $this->jikanClubMembers(['ann'])]);

        $this->graphQL('{ node(id: "'.$this->gid('Club', 7).'") { ... on Club { id members { edges { node { username } } } } } }')->assertJsonPath('data.node.members.edges.0.node.username', 'ann');
        $this->assertSame(['members:7:1'], $this->requested);
    }

    public function test_an_unknown_club_is_not_found_and_an_unreachable_one_is_retryable(): void
    {
        $this->givenMyAnimeListCommunity(['club:8' => new BadResponseException('down', 503)]);

        $this->graphQL('{ club(by: {malId: 7}) { name } }')->assertJsonPath('data.club', null)->assertJsonPath('errors.0.extensions', ['code' => 'NOT_FOUND', 'retryable' => false]);
        $this->graphQL('{ club(by: {malId: 8}) { name } }')->assertJsonPath('errors.0.extensions', ['code' => 'NOT_FOUND', 'retryable' => true]);
        $this->graphQL('{ club(by: {id: "'.$this->gid('Anime', 7).'"}) { name } }')->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND');
        $this->graphQL('{ club(by: {}) { name } }')->assertJsonPath('errors.0.message', "OneOf input object 'ClubBy' must specify exactly one field.");
    }

    public function test_the_entities_of_clubs_are_stubs_without_any_io(): void
    {
        $this->app->instance('JikanParser', \Mockery::mock(MalClient::class));

        $queries = $this->countMongoQueries(fn () => $this->graphQL('{ _entities(representations: [{__typename: "Club", malId: 7}, {__typename: "Club", id: "'.$this->gid('Club', 8).'"}, {__typename: "Club", id: "'.$this->gid('MyAnimeListUser', 'x').'"}]) { ... on Club { id malId } } }')
            ->assertExactJson(['data' => ['_entities' => [['id' => $this->gid('Club', 7), 'malId' => 7], ['id' => $this->gid('Club', 8), 'malId' => 8], null]]]));
        $this->assertSame(0, $queries);
    }

    public function test_the_clubs_are_the_local_catalog_in_the_order_of_the_rest_listing(): void
    {
        foreach ([3, 1, 2, 5, 4] as $id) {
            $this->club($id);
        }
        $this->givenMyAnimeListCommunity([]);
        $page = 'edges { cursor node { id malId name } } pageInfo { hasNextPage hasPreviousPage startCursor endCursor } totalCount';

        $this->graphQL("{ clubs(first: 2) { {$page} } }")
            ->assertJsonPath('data.clubs.edges.0.node', ['id' => $this->gid('Club', 1), 'malId' => 1, 'name' => 'Club 1'])
            ->assertJsonPath('data.clubs.pageInfo', ['hasNextPage' => true, 'hasPreviousPage' => false, 'startCursor' => $this->cursor(1), 'endCursor' => $this->cursor(2)])
            ->assertJsonPath('data.clubs.totalCount', 5);
        $this->graphQL('{ clubs(first: 2, after: "'.$this->cursor(3).'") { '.$page.' } }')
            ->assertJsonPath('data.clubs.edges.0.node.malId', 4)->assertJsonPath('data.clubs.edges.1.node.malId', 5)
            ->assertJsonPath('data.clubs.pageInfo.hasNextPage', false)->assertJsonPath('data.clubs.pageInfo.hasPreviousPage', true);
        $this->assertSame([], $this->requested);
    }

    public function test_the_clubs_are_filtered_and_ordered_as_the_rest_listing_does(): void
    {
        $this->club(1, ['name' => 'Alpha', 'category' => 'Anime', 'access' => 'public', 'members' => 10]);
        $this->club(2, ['name' => 'Beta', 'category' => 'Manga', 'access' => 'private', 'members' => 30]);
        $this->club(3, ['name' => 'Bravo', 'category' => 'Manga', 'access' => 'public', 'members' => 20]);
        $names = fn (string $args) => $this->graphQL("{ clubs({$args}) { edges { node { name } } } }")->json('data.clubs.edges.*.node.name');

        $this->assertSame(['Beta', 'Bravo'], $names('category: MANGA'));
        $this->assertSame(['Bravo'], $names('category: MANGA, type: PUBLIC'));
        $this->assertSame(['Beta', 'Bravo'], $names('letter: "B"'));
        $this->assertSame(['Beta', 'Bravo', 'Alpha'], $names('orderBy: MEMBERS_COUNT, sort: DESC'));
        $this->assertSame(['Alpha', 'Beta', 'Bravo'], $names('orderBy: NAME'));
        $this->assertSame(['Alpha'], $names('orderBy: CREATED, type: PUBLIC, category: ANIME'));
        $this->assertSame(['Alpha'], $names('query: "Alpha"'), 'a text goes to the search engine');
    }

    public function test_the_window_of_the_clubs_may_start_inside_a_page(): void
    {
        foreach (range(1, 6) as $id) {
            $this->club($id);
        }

        $this->graphQL('{ clubs(first: 3, after: "'.$this->cursor(2).'") { edges { node { malId } } pageInfo { hasNextPage } } }')
            ->assertJsonPath('data.clubs.edges.*.node.malId', [3, 4, 5])->assertJsonPath('data.clubs.pageInfo.hasNextPage', true);
        $this->graphQL('{ clubs(first: 3, after: "'.$this->cursor(5).'") { edges { node { malId } } pageInfo { hasNextPage } } }')
            ->assertJsonPath('data.clubs.edges.*.node.malId', [6])->assertJsonPath('data.clubs.pageInfo.hasNextPage', false);
    }

    public function test_the_clubs_refuse_a_text_with_control_characters(): void
    {
        $this->graphQL('{ clubs(query: "a\\tb") { edges { node { name } } } }')->assertJsonPath('errors.0.message', 'The query cannot contain any of the following characters: \n, \r, \t, \0, %0A');
    }

    public function test_the_members_are_the_search_of_my_anime_list_kept_as_a_feed(): void
    {
        $this->givenMyAnimeListCommunity(['users:xin:1' => $this->jikanUserSearch(['Xinil', 'Xina'])]);
        $page = 'edges { node { id username url lastOnline } } totalCount';

        $this->graphQL('{ myAnimeListUsers(query: "  XIN ", first: 5) { '.$page.' } }')->assertExactJson(['data' => ['myAnimeListUsers' => [
            'edges' => [
                ['node' => ['id' => $this->gid('MyAnimeListUser', 'Xinil'), 'username' => 'Xinil', 'url' => 'https://myanimelist.net/profile/Xinil', 'lastOnline' => '2026-12-03 00:00:00']],
                ['node' => ['id' => $this->gid('MyAnimeListUser', 'Xina'), 'username' => 'Xina', 'url' => 'https://myanimelist.net/profile/Xina', 'lastOnline' => '2026-12-03 00:00:00']],
            ],
            'totalCount' => 2,
        ]]]);
        $this->graphQL('{ myAnimeListUsers(query: "xin") { edges { node { username } } } }');
        $this->assertSame(['users:xin:1'], $this->requested, 'one crawl for the same search');
        $this->assertSame(['Xinil', 'Xina'], Profile::query()->where('summary_only', true)->orderBy('username', 'desc')->pluck('username')->all());
        $this->assertSame(1, CachedDocument::in('catalog_feeds')->where('request_hash', 'like', 'users:search:%')->count());
    }

    public function test_the_members_search_passes_its_filters_to_my_anime_list(): void
    {
        $this->givenMyAnimeListCommunity(['users::1' => $this->jikanUserSearch(['Ann'])]);

        $this->graphQL('{ myAnimeListUsers(gender: FEMALE, location: "Lisbon", minAge: 20, maxAge: 30) { edges { node { username } } } }')->assertJsonPath('data.myAnimeListUsers.edges.0.node.username', 'Ann');
        $this->assertSame(['users::1'], $this->requested);
    }

    public function test_a_short_text_is_not_asked_and_the_members_come_from_the_catalog(): void
    {
        Profile::factory()->createOne(['username' => 'Xinil', 'internal_username' => 'Xinil', 'createdAt' => now(), 'modifiedAt' => now()]);
        Profile::factory()->createOne(['username' => 'Other', 'internal_username' => 'Other', 'createdAt' => now(), 'modifiedAt' => now()]);
        $this->givenMyAnimeListCommunity([]);

        $this->graphQL('{ myAnimeListUsers(query: "xi") { edges { node { username } } } }')->assertExactJson(['data' => ['myAnimeListUsers' => ['edges' => [['node' => ['username' => 'Xinil']]]]]]);
        $this->graphQL('{ myAnimeListUsers(query: "xi", gender: MALE) { edges { node { username } } } }')->assertExactJson(['data' => ['myAnimeListUsers' => ['edges' => []]]]);
        $this->assertSame([], $this->requested);
    }

    public function test_a_random_member_is_one_of_the_catalog(): void
    {
        $this->graphQL('{ randomMyAnimeListUser { username } }')->assertExactJson(['data' => ['randomMyAnimeListUser' => null]]);

        Profile::factory()->createOne(['username' => 'Solo', 'internal_username' => 'Solo', 'createdAt' => now(), 'modifiedAt' => now()]);
        $this->graphQL('{ randomMyAnimeListUser { id username } }')->assertExactJson(['data' => ['randomMyAnimeListUser' => ['id' => $this->gid('MyAnimeListUser', 'Solo'), 'username' => 'Solo']]]);
    }

    public function test_the_top_reviews_cite_the_author_and_the_work(): void
    {
        $this->givenMyAnimeListCommunity(['reviews:anime:off:on:1' => $this->jikanReviews([10 => 'ann', 11 => 'bob'], hasNextPage: true)]);

        $this->graphQL('{ topReviews(first: 2) { totalCount edges { node { id text progress author { id username url } work { id ... on Anime { title } } } } pageInfo { hasNextPage } } }')
            ->assertJsonPath('data.topReviews.edges.0.node', [
                'id' => $this->gid('Review', 10), 'text' => 'Review 10', 'progress' => null, 'author' => ['id' => $this->gid('MyAnimeListUser', 'ann'), 'username' => 'ann', 'url' => 'https://myanimelist.net/profile/ann'],
                'work' => ['id' => $this->gid('Anime', 10), 'title' => 'Anime 10'],
            ])
            ->assertJsonPath('data.topReviews.pageInfo.hasNextPage', true)->assertJsonPath('data.topReviews.totalCount', null);
        $this->assertSame(['reviews:anime:off:on:1'], $this->requested);
        $this->assertNotNull(CachedDocument::in('common')->where('request_hash', 'reviews:top:anime:0:1:1')->first(), 'REST keeps its top of reviews under this key');
    }

    public function test_the_recent_reviews_of_mangas_are_asked_for_mangas(): void
    {
        $this->givenMyAnimeListCommunity(['reviews:manga:on:off:1' => $this->jikanReviews([20 => 'cid'])]);

        $this->graphQL('{ recentReviews(type: MANGA, spoilers: true, preliminary: false) { edges { node { malId } } } }')->assertJsonPath('data.recentReviews.edges.0.node.malId', 20);
        $this->assertSame(['reviews:manga:on:off:1'], $this->requested);
        $this->assertNotNull(CachedDocument::in('reviews')->where('request_hash', 'reviews:manga:mostVoted:1:0')->first(), 'REST keeps its recent reviews under this key');
    }

    public function test_the_recent_recommendations_are_pairs_of_works_written_by_members(): void
    {
        $this->givenMyAnimeListCommunity(['recs:anime:1' => $this->jikanRecentRecommendations([[1, 2, 'ann'], [3, 4, 'bob']], hasNextPage: true)]);

        $this->graphQL('{ recentRecommendations(type: ANIME, first: 1) { edges { node { id works { id } content author { username url } date } } pageInfo { hasNextPage } } }')
            ->assertExactJson(['data' => ['recentRecommendations' => [
                'edges' => [['node' => [
                    'id' => $this->gid('Recommendation', '1-2'), 'works' => [['id' => $this->gid('Anime', 1)], ['id' => $this->gid('Anime', 2)]], 'content' => 'If you liked 1 try 2',
                    'author' => ['username' => 'ann', 'url' => 'https://myanimelist.net/profile/ann'], 'date' => '2026-09-09 09:00:00',
                ]]],
                'pageInfo' => ['hasNextPage' => true],
            ]]]);
        $this->assertNotNull(CachedDocument::in('recommendations')->where('request_hash', 'recommendations:anime:1')->first(), 'REST keeps it under this key');
    }

    public function test_the_watch_page_lists_animes_with_their_new_episodes_and_promos(): void
    {
        $this->givenMyAnimeListCommunity([
            'watch:episodes' => $this->jikanWatchEpisodes([1, 2]),
            'watch:episodes:popular' => $this->jikanWatchEpisodes([3], episodes: 1),
            'watch:promos:1' => $this->jikanWatchPromos([4, 5], hasNextPage: true),
            'watch:promos:popular' => $this->jikanWatchPromos([6]),
        ]);

        $this->graphQL('{ recentEpisodes { anime { id title } regionLocked episodes { number title label url images { jpg { image } } } } }')->assertJsonPath('data.recentEpisodes', [
            ['anime' => ['id' => $this->gid('Anime', 1), 'title' => 'Anime 1'], 'regionLocked' => false, 'episodes' => [
                ['number' => 1, 'title' => null, 'label' => 'Episode 1', 'url' => 'https://myanimelist.net/anime/1/x/episode/1', 'images' => null],
                ['number' => 2, 'title' => null, 'label' => 'Episode 2', 'url' => 'https://myanimelist.net/anime/1/x/episode/2', 'images' => null],
            ]],
            ['anime' => ['id' => $this->gid('Anime', 2), 'title' => 'Anime 2'], 'regionLocked' => true, 'episodes' => [
                ['number' => 1, 'title' => null, 'label' => 'Episode 1', 'url' => 'https://myanimelist.net/anime/2/x/episode/1', 'images' => null],
                ['number' => 2, 'title' => null, 'label' => 'Episode 2', 'url' => 'https://myanimelist.net/anime/2/x/episode/2', 'images' => null],
            ]],
        ]);
        $this->graphQL('{ popularEpisodes { anime { id } episodes { number } } }')->assertJsonPath('data.popularEpisodes', [['anime' => ['id' => $this->gid('Anime', 3)], 'episodes' => [['number' => 1]]]]);
        $this->graphQL('{ recentPromos(first: 1) { edges { node { title anime { id title } trailer { youtubeId url embedUrl } } } pageInfo { hasNextPage } } }')
            ->assertJsonPath('data.recentPromos', [
                'edges' => [['node' => ['title' => 'Promo 4', 'anime' => ['id' => $this->gid('Anime', 4), 'title' => 'Anime 4'], 'trailer' => ['youtubeId' => 'yt4', 'url' => 'https://www.youtube.com/watch?v=yt4', 'embedUrl' => 'https://www.youtube.com/embed/yt4']]]],
                'pageInfo' => ['hasNextPage' => true],
            ]);
        $this->graphQL('{ popularPromos { title anime { id } } }')->assertJsonPath('data.popularPromos', [['title' => 'Promo 6', 'anime' => ['id' => $this->gid('Anime', 6)]]]);
        $this->assertSame(['watch:episodes', 'watch:episodes:popular', 'watch:promos:1', 'watch:promos:popular'], $this->requested);
        foreach (['watch:episodes:recent', 'watch:episodes:popular', 'watch:promos:recent:1', 'watch:promos:popular'] as $key) {
            $this->assertNotNull(CachedDocument::in('watch')->where('request_hash', $key)->first(), "REST keeps `{$key}`");
        }
    }

    public function test_a_failing_root_fails_only_that_root(): void
    {
        $this->givenMyAnimeListCommunity(['watch:episodes:popular' => $this->jikanWatchEpisodes([3])]);

        $response = $this->graphQL('{ recentEpisodes { regionLocked } popularEpisodes { regionLocked } }')
            ->assertJsonPath('data', null);
        $this->assertSame('NOT_FOUND', $response->json('errors.0.extensions.code'));
    }
}

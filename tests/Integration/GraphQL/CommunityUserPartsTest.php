<?php

namespace Tests\Integration\GraphQL;

use App\Models\Profile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Jikan\MyAnimeList\MalClient;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\Concerns\UsesFakeCommunity;
use Tests\Concerns\UsesFakeMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/** The pages MyAnimeList keeps for a member (reviews, recommendations, clubs, history, lists) and `_entities`. */
class CommunityUserPartsTest extends IntegrationTestCase
{
    use MakesGraphQLRequests;
    use UsesFakeCommunity;
    use UsesFakeMyAnimeList;
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->searchIndexModelCleanupList = [Profile::class];
        Cache::flush();
    }

    /** The member by its name, without crawling its profile (what the selection needs is in the pages). */
    private function user(string $selection, string $username = 'Xinil'): string
    {
        return '{ node(id: "'.$this->gid('MyAnimeListUser', $username)."\") { ... on MyAnimeListUser { {$selection} } } }";
    }

    public function test_the_reviews_of_a_member_are_theirs_about_the_works_they_cite(): void
    {
        $this->givenMyAnimeListCommunity(['profile:Xinil' => $this->jikanProfile('Xinil'), 'userreviews:Xinil:1' => $this->jikanUserReviews([5, 6])]);

        $this->graphQL('{ myAnimeListUser(by: {username: "Xinil"}) { reviews { totalCount edges { node { id malId url date text score tags isSpoiler isPreliminary progress reactions { overall nice loveIt funny confusing informative wellWritten creative } author { username url } work { id ... on Anime { title } } } } } } }')
            ->assertJsonPath('data.myAnimeListUser.reviews.totalCount', 2)
            ->assertJsonPath('data.myAnimeListUser.reviews.edges.1.node', [
                'id' => $this->gid('Review', 6), 'malId' => 6, 'url' => 'https://myanimelist.net/reviews.php?id=6', 'date' => '2026-10-01 12:00:00', 'text' => 'Review 6', 'score' => 8,
                'tags' => ['Recommended', 'Story'], 'isSpoiler' => false, 'isPreliminary' => true, 'progress' => 12,
                'reactions' => ['overall' => 10, 'nice' => 1, 'loveIt' => 2, 'funny' => 3, 'confusing' => 4, 'informative' => 5, 'wellWritten' => 6, 'creative' => 7],
                'author' => ['username' => 'Xinil', 'url' => 'https://myanimelist.net/profile/Xinil'], 'work' => ['id' => $this->gid('Anime', 6), 'title' => 'Anime 6'],
            ]);
    }

    public function test_the_recommendations_of_a_member_are_pairs_of_works_with_the_member_as_author(): void
    {
        $this->givenMyAnimeListCommunity(['userrecs:Xinil:1' => $this->jikanUserRecommendations([[1, 2, 'Xinil']])]);

        $this->graphQL($this->user('recommendations { edges { node { id works { id ... on Anime { title } } content author { username } date } } }'))
            ->assertJsonPath('data.node.recommendations.edges.0.node', [
                'id' => $this->gid('Recommendation', '1-2'), 'works' => [['id' => $this->gid('Anime', 1), 'title' => 'Anime 1'], ['id' => $this->gid('Anime', 2), 'title' => 'Anime 2']],
                'content' => 'If you liked 1 try 2', 'author' => ['username' => 'Xinil'], 'date' => '2026-09-09 09:00:00',
            ]);
    }

    public function test_the_clubs_of_a_member_are_clubs_in_one_page(): void
    {
        $this->givenMyAnimeListCommunity(['userclubs:Xinil' => $this->jikanUserClubs([10 => 'Ten', 20 => 'Twenty', 30 => 'Thirty'])]);

        $this->graphQL($this->user('clubs(first: 2, after: "'.base64_encode('offset:1').'") { totalCount edges { node { id malId name url } } pageInfo { hasNextPage } }'))
            ->assertJsonPath('data.node.clubs', [
                'totalCount' => 3,
                'edges' => [
                    ['node' => ['id' => $this->gid('Club', 20), 'malId' => 20, 'name' => 'Twenty', 'url' => 'https://myanimelist.net/clubs.php?cid=20']],
                    ['node' => ['id' => $this->gid('Club', 30), 'malId' => 30, 'name' => 'Thirty', 'url' => 'https://myanimelist.net/clubs.php?cid=30']],
                ],
                'pageInfo' => ['hasNextPage' => false],
            ]);
        $this->assertSame(['userclubs:Xinil'], $this->requested);
    }

    public function test_the_history_is_one_list_per_kind(): void
    {
        $this->givenMyAnimeListCommunity([
            'history:Xinil:' => $this->jikanHistory([[1, 'anime'], [2, 'manga']]),
            'history:Xinil:manga' => $this->jikanHistory([[2, 'manga']]),
        ]);

        $this->graphQL($this->user('history { increment date work { __typename id } }'))->assertJsonPath('data.node.history', [
            ['increment' => 3, 'date' => '2026-12-05 08:00:00', 'work' => ['__typename' => 'Anime', 'id' => $this->gid('Anime', 1)]],
            ['increment' => 4, 'date' => '2026-12-04 08:00:00', 'work' => ['__typename' => 'Manga', 'id' => $this->gid('Manga', 2)]],
        ]);
        $this->graphQL($this->user('history(kind: MANGA) { work { id } }'))->assertJsonPath('data.node.history', [['work' => ['id' => $this->gid('Manga', 2)]]]);
        $this->assertSame(['history:Xinil:', 'history:Xinil:manga'], $this->requested);
    }

    public function test_the_anime_list_carries_what_the_member_recorded_and_pages_by_300(): void
    {
        $this->givenMyAnimeListCommunity([
            'animelist:Xinil:7:1' => $this->jikanAnimeList(range(1, 300)),
            'animelist:Xinil:7:2' => $this->jikanAnimeList([301, 11]),
            'animelist:Xinil:2:1' => $this->jikanAnimeList([3]),
        ]);
        $edge = 'edges { cursor status score episodesWatched isRewatching startDate finishDate tags node { id title url } }';

        $this->graphQL($this->user('animeList(first: 3, after: "'.base64_encode('offset:299')."\") { {$edge} pageInfo { hasNextPage } totalCount }"))
            ->assertJsonPath('data.node.animeList.edges.0', [
                'cursor' => base64_encode('offset:300'), 'status' => 'Watching', 'score' => 0 + (300 % 11), 'episodesWatched' => 300, 'isRewatching' => false, 'startDate' => '2020-01-05', 'finishDate' => null,
                'tags' => ['seinen', 'action'], 'node' => ['id' => $this->gid('Anime', 300), 'title' => 'Anime 300', 'url' => 'https://myanimelist.net/anime/300/x'],
            ])
            ->assertJsonPath('data.node.animeList.edges.2.node.id', $this->gid('Anime', 11))
            ->assertJsonPath('data.node.animeList.edges.2.score', null)
            ->assertJsonPath('data.node.animeList.pageInfo.hasNextPage', false)
            ->assertJsonPath('data.node.animeList.totalCount', 302);
        $this->assertSame(['animelist:Xinil:7:1', 'animelist:Xinil:7:2'], $this->requested);

        $this->graphQL($this->user('animeList(status: COMPLETED) { totalCount edges { node { id } } }'))->assertJsonPath('data.node.animeList.edges.0.node.id', $this->gid('Anime', 3));
        $this->assertSame(['animelist:Xinil:7:1', 'animelist:Xinil:7:2', 'animelist:Xinil:2:1'], $this->requested);
    }

    public function test_the_manga_list_carries_what_the_member_recorded(): void
    {
        $this->givenMyAnimeListCommunity(['mangalist:Xinil:6:1' => $this->jikanMangaList([4])]);

        $this->graphQL($this->user('mangaList(status: PLAN_TO_READ) { edges { status score chaptersRead volumesRead isRereading startDate finishDate tags node { id title } } }'))
            ->assertJsonPath('data.node.mangaList.edges', [[
                'status' => 'Completed', 'score' => 8, 'chaptersRead' => 40, 'volumesRead' => 4, 'isRereading' => false, 'startDate' => null, 'finishDate' => '2021-03-04', 'tags' => [],
                'node' => ['id' => $this->gid('Manga', 4), 'title' => 'Manga 4'],
            ]]);
    }

    public function test_a_page_my_anime_list_does_not_have_fails_only_that_field(): void
    {
        $this->givenMyAnimeListCommunity(['userclubs:Xinil' => $this->jikanUserClubs([1 => 'One'])]); // reviews: 404

        $response = $this->graphQL($this->user('username reviews { totalCount } clubs { totalCount }'))
            ->assertJsonPath('data.node', ['username' => 'Xinil', 'reviews' => null, 'clubs' => ['totalCount' => 1]]);
        $this->assertSame('NOT_FOUND', $response->json('errors.0.extensions.code'));
        $this->assertSame(['node', 'reviews'], $response->json('errors.0.path'));
    }

    public function test_the_same_page_of_many_members_is_read_with_one_query(): void
    {
        $names = ['ann', 'bob', 'cid'];
        foreach ($names as $name) {
            DB::table('users_clubs')->insert(['request_hash' => "users:{$name}:clubs", 'createdAt' => now(), 'modifiedAt' => now(), 'results' => [['mal_id' => 1, 'name' => 'One', 'url' => 'u']]]);
        }
        $this->givenMyAnimeListCommunity([]);
        $ids = implode(',', array_map(fn (string $name) => '"'.$this->gid('MyAnimeListUser', $name).'"', $names));

        $queries = $this->countMongoQueries(fn () => $this->graphQL("{ nodes(ids: [{$ids}]) { ... on MyAnimeListUser { clubs { totalCount } } } }")
            ->assertJsonPath('data.nodes.2.clubs.totalCount', 1)->assertJsonMissingPath('errors'));

        $this->assertSame(1, $queries);
        $this->assertSame([], $this->requested);
    }

    public function test_the_entities_of_members_are_stubs_without_any_io(): void
    {
        $this->app->instance('JikanParser', \Mockery::mock(MalClient::class)); // any call would fail
        $representations = '{__typename: "MyAnimeListUser", username: "Xinil"}, {__typename: "MyAnimeListUser", id: "'.$this->gid('MyAnimeListUser', 'bob').'"}, {__typename: "MyAnimeListUser", id: "'.$this->gid('Club', '1').'"}, {__typename: "MyAnimeListUser", id: "nonsense"}';

        $queries = $this->countMongoQueries(fn () => $this->graphQL("{ _entities(representations: [{$representations}]) { ... on MyAnimeListUser { id username } } }")
            ->assertExactJson(['data' => ['_entities' => [
                ['id' => $this->gid('MyAnimeListUser', 'Xinil'), 'username' => 'Xinil'],
                ['id' => $this->gid('MyAnimeListUser', 'bob'), 'username' => 'bob'],
                null,
                null,
            ]]]));

        $this->assertSame(0, $queries);
    }

    public function test_an_entity_is_hydrated_only_for_what_it_does_not_know(): void
    {
        $this->givenMyAnimeListCommunity(['profile:Xinil' => $this->jikanProfile('Xinil')]);

        $this->graphQL('{ _entities(representations: [{__typename: "MyAnimeListUser", username: "Xinil"}]) { ... on MyAnimeListUser { username location } } }')
            ->assertJsonPath('data._entities.0', ['username' => 'Xinil', 'location' => 'Lisbon']);
        $this->assertSame(['profile:Xinil'], $this->requested);
    }
}

<?php

namespace Tests\Integration\GraphQL;

use App\Models\Profile;
use Illuminate\Support\Facades\Cache;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\Concerns\UsesFakeCommunity;
use Tests\Concerns\UsesFakeMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/** MyAnimeListUser: the root, the parts of its profile, and the pages MyAnimeList keeps for it. */
class CommunityUserTest extends IntegrationTestCase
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

    private function cursor(int $offset): string
    {
        return base64_encode("offset:{$offset}");
    }

    public function test_the_profile_is_crawled_once_and_answers_its_fields(): void
    {
        $this->givenMyAnimeListCommunity(['profile:Xinil' => $this->jikanProfile('Xinil')]);

        $query = '{ myAnimeListUser(by: {username: "Xinil"}) { id malId username url images { jpg { image } } lastOnline gender birthday location joined about
            statistics { anime { days meanScore inProgress completed onHold dropped planned totalEntries progress repeated volumes } manga { days progress repeated volumes planned } }
            favorites { animes { id title url } mangas { id } characters { id name } people { id name } }
            updates { score status progress total volumesRead date user { username } work { __typename id ... on Anime { title } ... on Manga { title } } }
            externalLinks { name url } } }';
        $this->graphQL($query)->assertExactJson(['data' => ['myAnimeListUser' => [
            'id' => $this->gid('MyAnimeListUser', 'Xinil'), 'malId' => 77, 'username' => 'Xinil', 'url' => 'https://myanimelist.net/profile/Xinil',
            'images' => ['jpg' => ['image' => 'https://cdn.myanimelist.net/images/userimages/Xinil.jpg']],
            'lastOnline' => '2026-12-01 10:00:00', 'gender' => 'Female', 'birthday' => '1990-02-03', 'location' => 'Lisbon', 'joined' => '2010-05-01 00:00:00', 'about' => 'Hello, I like anime.',
            'statistics' => [
                'anime' => ['days' => 12.5, 'meanScore' => 7.25, 'inProgress' => 1, 'completed' => 4, 'onHold' => 1, 'dropped' => 0, 'planned' => 1, 'totalEntries' => 7, 'progress' => 120, 'repeated' => 2, 'volumes' => null],
                'manga' => ['days' => 3.0, 'progress' => 90, 'repeated' => 0, 'volumes' => 9, 'planned' => 1],
            ],
            'favorites' => [
                'animes' => [['id' => $this->gid('Anime', 1), 'title' => 'Fav anime', 'url' => 'https://myanimelist.net/anime/1/x']], 'mangas' => [],
                'characters' => [['id' => $this->gid('Character', 5), 'name' => 'Fav character']], 'people' => [['id' => $this->gid('Person', 6), 'name' => 'Fav person']],
            ],
            // newest first, and the member is the owner of the page
            'updates' => [
                ['score' => null, 'status' => 'Reading', 'progress' => 3, 'total' => null, 'volumesRead' => null, 'date' => '2026-12-01 09:00:00', 'user' => ['username' => 'Xinil'], 'work' => ['__typename' => 'Manga', 'id' => $this->gid('Manga', 2), 'title' => 'Manga 2']],
                ['score' => 9, 'status' => 'Watching', 'progress' => 5, 'total' => 26, 'volumesRead' => null, 'date' => '2026-11-30 10:00:00', 'user' => ['username' => 'Xinil'], 'work' => ['__typename' => 'Anime', 'id' => $this->gid('Anime', 1), 'title' => 'Anime 1']],
            ],
            'externalLinks' => [['name' => 'Twitter', 'url' => 'https://twitter.com/x'], ['name' => 'Blog', 'url' => 'https://blog.test']],
        ]]]);
        $this->assertSame(['profile:Xinil'], $this->requested);

        $this->graphQL('{ myAnimeListUser(by: {id: "'.$this->gid('MyAnimeListUser', 'Xinil').'"}) { username about } }')->assertJsonPath('data.myAnimeListUser.about', 'Hello, I like anime.');
        $this->assertSame(['profile:Xinil'], $this->requested, 'within the TTL nothing is crawled again');
    }

    public function test_an_unknown_member_is_not_found_and_so_is_a_name_that_cannot_be_one(): void
    {
        $this->givenMyAnimeListCommunity([]);

        $this->graphQL('{ myAnimeListUser(by: {username: "ghost"}) { username } }')
            ->assertJsonPath('data.myAnimeListUser', null)->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND')->assertJsonPath('errors.0.extensions.retryable', false);
        $this->graphQL('{ myAnimeListUser(by: {username: "../anime/1"}) { username } }')->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND');
        $this->graphQL('{ myAnimeListUser(by: {id: "'.$this->gid('Club', 'ghost').'"}) { username } }')->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND');
        $this->assertSame(['profile:ghost'], $this->requested, 'a name that cannot be a member never reaches MyAnimeList');
    }

    public function test_the_by_argument_takes_exactly_one_key(): void
    {
        $this->graphQL('{ myAnimeListUser(by: {}) { username } }')
            ->assertJsonPath('errors.0.message', "OneOf input object 'MyAnimeListUserBy' must specify exactly one field.");
        $this->graphQL('{ myAnimeListUser(by: {username: "a", id: "'.$this->gid('MyAnimeListUser', 'a').'"}) { username } }')
            ->assertJsonPath('errors.0.message', "OneOf input object 'MyAnimeListUserBy' must specify exactly one field, but 2 fields were provided.");
    }

    public function test_the_friends_are_a_connection_over_the_pages_of_my_anime_list(): void
    {
        $this->givenMyAnimeListCommunity([
            'profile:Xinil' => $this->jikanProfile('Xinil'),
            'friends:Xinil:1' => $this->jikanFriends(['ann' => '2020-01-01T00:00:00+00:00', 'bob' => '2020-02-02T00:00:00+00:00'], hasNextPage: true),
            'friends:Xinil:2' => $this->jikanFriends(['cid' => '2020-03-03T00:00:00+00:00', 'dan' => '2020-04-04T00:00:00+00:00'], hasNextPage: true),
            'friends:Xinil:3' => $this->jikanFriends(['eve' => '2020-05-05T00:00:00+00:00']),
        ]);
        $page = 'edges { cursor friendsSince node { id username url lastOnline } } pageInfo { hasNextPage hasPreviousPage startCursor endCursor } totalCount';

        $this->graphQL('{ myAnimeListUser(by: {username: "Xinil"}) { friends(first: 3, after: "'.$this->cursor(1).'") { '.$page.' } } }')
            ->assertJsonPath('data.myAnimeListUser.friends.edges.0', ['cursor' => $this->cursor(2), 'friendsSince' => '2020-02-02 00:00:00', 'node' => ['id' => $this->gid('MyAnimeListUser', 'bob'), 'username' => 'bob', 'url' => 'https://myanimelist.net/profile/bob', 'lastOnline' => '2026-12-02 00:00:00']])
            ->assertJsonPath('data.myAnimeListUser.friends.edges.2.node.username', 'dan')
            ->assertJsonPath('data.myAnimeListUser.friends.pageInfo', ['hasNextPage' => true, 'hasPreviousPage' => true, 'startCursor' => $this->cursor(2), 'endCursor' => $this->cursor(4)])
            ->assertJsonPath('data.myAnimeListUser.friends.totalCount', null);
        $this->assertSame(['profile:Xinil', 'friends:Xinil:1', 'friends:Xinil:2'], $this->requested);

        $this->graphQL('{ myAnimeListUser(by: {username: "Xinil"}) { friends(first: 10, after: "'.$this->cursor(4).'") { '.$page.' } } }')
            ->assertJsonCount(1, 'data.myAnimeListUser.friends.edges')
            ->assertJsonPath('data.myAnimeListUser.friends.pageInfo.hasNextPage', false)
            ->assertJsonPath('data.myAnimeListUser.friends.totalCount', 5);
        $this->assertSame(['profile:Xinil', 'friends:Xinil:1', 'friends:Xinil:2', 'friends:Xinil:3'], $this->requested, 'a page is crawled once');
    }

    public function test_the_parts_that_need_only_the_name_do_not_crawl_the_profile(): void
    {
        $this->givenMyAnimeListCommunity(['friends:Xinil:1' => $this->jikanFriends(['ann' => '2020-01-01T00:00:00+00:00'])]);
        $this->graphQL('{ node(id: "'.$this->gid('MyAnimeListUser', 'Xinil').'") { ... on MyAnimeListUser { id username friends { edges { node { username } } } } } }')
            ->assertJsonPath('data.node.friends.edges.0.node.username', 'ann');
        $this->assertSame(['friends:Xinil:1'], $this->requested);
    }

    public function test_a_friend_is_a_stub_that_crawls_its_profile_only_for_what_it_does_not_carry(): void
    {
        $this->givenMyAnimeListCommunity([
            'friends:Xinil:1' => $this->jikanFriends(['ann' => '2020-01-01T00:00:00+00:00', 'bob' => '2020-01-02T00:00:00+00:00']),
            'profile:ann' => $this->jikanProfile('ann', 1), 'profile:bob' => $this->jikanProfile('bob', 2),
        ]);
        $this->graphQL('{ node(id: "'.$this->gid('MyAnimeListUser', 'Xinil').'") { ... on MyAnimeListUser { friends { edges { node { username images { jpg { image } } } } } } } }');
        $this->assertSame(['friends:Xinil:1'], $this->requested, 'the citation carries the name, the page and the avatar');

        $this->graphQL('{ node(id: "'.$this->gid('MyAnimeListUser', 'Xinil').'") { ... on MyAnimeListUser { friends { edges { node { malId location } } } } } }')
            ->assertJsonPath('data.node.friends.edges.0.node', ['malId' => 1, 'location' => 'Lisbon'])
            ->assertJsonPath('data.node.friends.edges.1.node', ['malId' => 2, 'location' => 'Lisbon']);
        $this->assertSame(['friends:Xinil:1', 'profile:ann', 'profile:bob'], $this->requested);
    }
}

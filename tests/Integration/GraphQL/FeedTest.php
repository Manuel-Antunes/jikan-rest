<?php

namespace Tests\Integration\GraphQL;

use App\GraphQL\Support\Feed;
use App\Models\CachedDocument;
use App\Models\Character;
use App\Models\Profile;
use Illuminate\Support\Facades\Cache;
use Jikan\Exception\BadResponseException;
use Jikan\Model\Resource\CharacterImageResource\CharacterImageResource;
use Jikan\Model\Resource\UserImageResource\UserImageResource;
use Jikan\Model\Search\UserSearch;
use Jikan\Model\Search\UserSearchListItem;
use Jikan\Model\Top\TopCharacterListItem;
use Jikan\Model\Top\TopCharacters;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Search\UserSearchRequest;
use Jikan\Request\Top\TopCharactersRequest;
use Tests\Concerns\UsesFakeMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/** The generic Feed (a list page of MyAnimeList as stored models) on lists that are not of animes. */
class FeedTest extends IntegrationTestCase
{
    use UsesFakeMyAnimeList;
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->searchIndexModelCleanupList = [Character::class, Profile::class];
        Cache::flush();
    }

    /** @param  array<string, mixed>  $answers  `top-characters:{page}` and `users:{query}:{page}`: what the client returns, or a Throwable */
    private function givenMyAnimeListLists(array $answers): void
    {
        $answer = function (string $key) use ($answers) {
            $this->requested[] = $key;
            $answer = $answers[$key] ?? new BadResponseException('Not found', 404);

            return $answer instanceof \Throwable ? throw $answer : $answer;
        };
        $client = \Mockery::mock(MalClient::class);
        $client->shouldReceive('getTopCharacters')->andReturnUsing(fn (TopCharactersRequest $request) => $answer("top-characters:{$request->getPage()}"));
        $client->shouldReceive('getUserSearch')->andReturnUsing(fn (UserSearchRequest $request) => $answer("users:{$request->getQuery()}:{$request->getPage()}"));
        $this->app->instance('JikanParser', $client);
    }

    /** @param  int[]  $ids  the title of a character in the top is its name */
    private function jikanTopCharacters(array $ids, bool $hasNextPage = true): TopCharacters
    {
        return $this->jikanModel(TopCharacters::class, [
            'hasNextPage' => $hasNextPage,
            'lastVisiblePage' => 20,
            'results' => array_map(fn (int $id) => $this->jikanModel(TopCharacterListItem::class, [
                'malId' => $id, 'rank' => $id, 'title' => "Character {$id}", 'url' => "https://myanimelist.net/character/{$id}",
                'images' => CharacterImageResource::factory("https://cdn.myanimelist.net/images/characters/1/{$id}.jpg"),
                'nameKanji' => '岡', 'animeography' => [], 'mangaography' => [], 'favorites' => 1000 - $id,
            ]), $ids),
        ]);
    }

    private function topCharacters(): Feed
    {
        return Feed::of(Character::class, 'character:top', fn (MalClient $jikan, int $page) => $jikan->getTopCharacters(new TopCharactersRequest($page)));
    }

    private function fallbackNever(): \Closure
    {
        return fn () => $this->fail('MyAnimeList answered: the fallback must not run');
    }

    public function test_the_top_of_characters_is_stored_as_summaries_in_order_and_crawled_once(): void
    {
        $this->givenMyAnimeListLists(['top-characters:1' => $this->jikanTopCharacters([30, 10, 20])]);

        $connection = $this->topCharacters()->connection(['first' => 2], $this->fallbackNever());

        $this->assertSame([30, 10], array_map(fn (array $edge) => $edge['node']->mal_id, $connection['edges']));
        $this->assertSame([base64_encode('offset:1'), base64_encode('offset:2')], array_column($connection['edges'], 'cursor'));
        $this->assertTrue($connection['pageInfo']['hasNextPage']);
        $this->assertNull($connection['totalCount']);

        $page = CachedDocument::in('catalog_feeds')->where('request_hash', 'character:top:1')->sole();
        $this->assertSame([30, 10, 20], $page->ids);

        $character = Character::query()->where('mal_id', 30)->sole();
        $this->assertTrue($character->summary_only);
        $this->assertSame('character:30', $character->request_hash);
        $this->assertSame(['Character 30', 'https://myanimelist.net/character/30', 970], [$character->name, $character->url, $character->member_favorites]);
        $this->assertSame('https://cdn.myanimelist.net/images/characters/1/30.jpg', $character->images['jpg']['image_url']);

        $this->topCharacters()->connection(['first' => 3, 'after' => base64_encode('offset:0')], $this->fallbackNever());
        $this->assertSame(['top-characters:1'], $this->requested, 'within the feed TTL nothing is crawled again');
    }

    public function test_the_last_page_knows_the_total_and_a_window_spans_two_pages(): void
    {
        $pageSize = 2;
        $feed = Feed::of(Character::class, 'character:top', fn (MalClient $jikan, int $page) => $jikan->getTopCharacters(new TopCharactersRequest($page)), $pageSize);
        $this->givenMyAnimeListLists([
            'top-characters:1' => $this->jikanTopCharacters([1, 2]),
            'top-characters:2' => $this->jikanTopCharacters([3], hasNextPage: false),
        ]);

        $connection = $feed->connection(['first' => 3, 'after' => base64_encode('offset:1')], $this->fallbackNever());

        $this->assertSame([2, 3], array_map(fn (array $edge) => $edge['node']->mal_id, $connection['edges']));
        $this->assertFalse($connection['pageInfo']['hasNextPage']);
        $this->assertTrue($connection['pageInfo']['hasPreviousPage']);
        $this->assertSame(3, $connection['totalCount']);
    }

    public function test_a_window_past_the_end_stops_at_the_last_page_instead_of_falling_back(): void
    {
        $feed = Feed::of(Character::class, 'character:top', fn (MalClient $jikan, int $page) => $jikan->getTopCharacters(new TopCharactersRequest($page)), 2);
        // page 2 of a one-page list would 404 (no answer given): asking it threw the whole window to the fallback
        $this->givenMyAnimeListLists(['top-characters:1' => $this->jikanTopCharacters([1], hasNextPage: false)]);

        $connection = $feed->connection(['first' => 5], $this->fallbackNever());

        $this->assertSame([1], array_map(fn (array $edge) => $edge['node']->mal_id, $connection['edges']));
        $this->assertSame(['top-characters:1'], $this->requested);
        $this->assertFalse($connection['pageInfo']['hasNextPage']);
        $this->assertSame(1, $connection['totalCount']);
    }

    public function test_a_feed_of_users_is_made_of_usernames(): void
    {
        $users = $this->jikanModel(UserSearch::class, [
            'hasNextPage' => false,
            'lastVisiblePage' => 1,
            'results' => array_map(fn (string $name) => $this->jikanModel(UserSearchListItem::class, [
                'username' => $name, 'url' => "https://myanimelist.net/profile/{$name}",
                'images' => UserImageResource::factory("https://cdn.myanimelist.net/images/userimages/{$name}.jpg"), 'lastOnline' => null,
            ]), ['Xinil', 'Ryo']),
        ]);
        $this->givenMyAnimeListLists(['users:xin:1' => $users]);

        $feed = Feed::search(Profile::class, 'user', '  XIN ', fn (MalClient $jikan, int $page, string $query) => $jikan->getUserSearch(new UserSearchRequest($query, $page)));
        $connection = $feed->connection([], $this->fallbackNever());

        $this->assertSame(['Xinil', 'Ryo'], array_map(fn (array $edge) => $edge['node']->username, $connection['edges']));
        $this->assertSame(['Xinil', 'Ryo'], CachedDocument::in('catalog_feeds')->where('request_hash', 'user:search:'.sha1('xin').':1')->sole()->ids);
        $profile = Profile::query()->where('internal_username', 'Xinil')->sole();
        $this->assertTrue($profile->summary_only);
        $this->assertSame('https://myanimelist.net/profile/Xinil', $profile->url);
        $this->assertSame(2, $connection['totalCount']);
    }

    public function test_the_fallback_serves_what_my_anime_list_cannot(): void
    {
        $this->givenMyAnimeListLists(['top-characters:1' => new BadResponseException('Service unavailable', 503)]);
        Character::factory()->createOne(['mal_id' => 5, 'name' => 'Stored']);

        $asked = [];
        $connection = $this->topCharacters()->connection(['first' => 1], function (int $offset, int $limit) use (&$asked) {
            $asked = [$offset, $limit];

            return Character::query()->orderBy('mal_id')->skip($offset)->take($limit)->get();
        });

        $this->assertSame([0, 2], $asked, 'one more than asked tells whether there is a next page');
        $this->assertSame(['Stored'], array_map(fn (array $edge) => $edge['node']->name, $connection['edges']));
        $this->assertFalse($connection['pageInfo']['hasNextPage']);
    }

    public function test_a_search_text_my_anime_list_refuses_is_not_asked(): void
    {
        $this->givenMyAnimeListLists([]);
        $feed = Feed::search(Character::class, 'character', 'ab', fn () => $this->fail('too short to ask'));

        $connection = $feed->connection([], fn () => collect());

        $this->assertSame([], $connection['edges']);
        $this->assertSame([], $this->requested);
    }
}

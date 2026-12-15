<?php

namespace Tests\Integration\GraphQL;

use App\Models\Anime;
use App\Models\Profile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\Concerns\UsesFakeCommunity;
use Tests\Concerns\UsesFakeMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/**
 * The types this family owns but other families produce: a work's reviews, news, forum topics and user updates are raw
 * documents (the REST items) that the resolvers of Review, NewsArticle, ForumTopic and ListUpdate read. The documents are
 * stored under the keys REST uses, so nothing is scraped.
 */
class CommunityProducersTest extends IntegrationTestCase
{
    use MakesGraphQLRequests;
    use UsesFakeCommunity;
    use UsesFakeMyAnimeList;
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->searchIndexModelCleanupList = [Anime::class, Profile::class];
        Cache::flush();
        Anime::factory()->createOne(['mal_id' => 1, 'title' => 'Cowboy Bebop', 'url' => 'https://myanimelist.net/anime/1/Cowboy_Bebop', 'createdAt' => now(), 'modifiedAt' => now()]);
        $this->givenMyAnimeListCommunity([]);
    }

    private function document(string $collection, string $key, array $attributes): void
    {
        DB::table($collection)->insert(['request_hash' => $key, 'createdAt' => now(), 'modifiedAt' => now(), 'has_next_page' => false, 'last_visible_page' => 1, ...$attributes]);
    }

    public function test_the_reviews_of_a_work_carry_their_author_and_get_the_work_from_the_producer(): void
    {
        $this->document('anime_reviews', 'anime:1:reviews:1:mostVoted:0:1', ['results' => [[
            'mal_id' => 5, 'url' => 'https://myanimelist.net/reviews.php?id=5', 'type' => 'Recommended', 'date' => '2024-01-01T00:00:00+00:00', 'review' => 'Great', 'score' => 9, 'tags' => ['Recommended'],
            'is_spoiler' => true, 'is_preliminary' => false, 'episodes_watched' => 26, 'reactions' => ['overall' => 3, 'nice' => 1, 'love_it' => 1, 'funny' => 0, 'confusing' => 0, 'informative' => 1, 'well_written' => 0, 'creative' => 0],
            'user' => ['username' => 'someone', 'url' => 'https://myanimelist.net/profile/someone', 'images' => ['jpg' => ['image_url' => 'https://cdn.myanimelist.net/a.jpg']]],
        ]]]);

        $this->graphQL('{ anime(by: {malId: 1}) { reviews { edges { node { id text date tags isSpoiler isPreliminary progress reactions { overall loveIt informative } author { id username url images { jpg { image } } } work { id ... on Anime { title } } } } } } }')
            ->assertExactJson(['data' => ['anime' => ['reviews' => ['edges' => [['node' => [
                'id' => $this->gid('Review', 5), 'text' => 'Great', 'date' => '2024-01-01 00:00:00', 'tags' => ['Recommended'], 'isSpoiler' => true, 'isPreliminary' => false, 'progress' => 26,
                'reactions' => ['overall' => 3, 'loveIt' => 1, 'informative' => 1],
                'author' => ['id' => $this->gid('MyAnimeListUser', 'someone'), 'username' => 'someone', 'url' => 'https://myanimelist.net/profile/someone', 'images' => ['jpg' => ['image' => 'https://cdn.myanimelist.net/a.jpg']]],
                'work' => ['id' => $this->gid('Anime', 1), 'title' => 'Cowboy Bebop'],
            ]]]]]]]);
        $this->assertSame([], $this->requested, 'the author and the work are stubs: nothing is crawled for what the citations carry');
    }

    public function test_the_user_updates_of_a_work_are_list_updates_by_members(): void
    {
        $this->document('anime_userupdates', 'anime:1:userupdates:1', ['results' => [
            ['user' => ['username' => 'a', 'url' => 'https://myanimelist.net/profile/a', 'images' => null], 'score' => 8, 'status' => 'Watching', 'episodes_seen' => 3, 'episodes_total' => 26, 'date' => '2024-02-03T04:05:06+00:00'],
        ]]);

        $this->graphQL('{ anime(by: {malId: 1}) { userUpdates { edges { node { user { username } work { ... on Anime { title } } score status progress total volumesRead volumesTotal date } } } } }')
            ->assertJsonPath('data.anime.userUpdates.edges.0.node', [
                'user' => ['username' => 'a'], 'work' => ['title' => 'Cowboy Bebop'], 'score' => 8, 'status' => 'Watching', 'progress' => 3, 'total' => 26, 'volumesRead' => null, 'volumesTotal' => null, 'date' => '2024-02-03 04:05:06',
            ]);
    }

    public function test_the_news_and_the_forum_topics_of_a_work_have_their_authors(): void
    {
        $this->document('anime_news', 'anime:1:news:1', ['results' => [[
            'mal_id' => 11, 'url' => 'https://myanimelist.net/news/11', 'title' => 'News', 'date' => '2024-03-01T00:00:00+00:00', 'author_username' => 'editor', 'author_url' => 'https://myanimelist.net/profile/editor',
            'forum_url' => 'https://myanimelist.net/forum/?topicid=11', 'images' => ['jpg' => ['image_url' => 'https://cdn.myanimelist.net/n.jpg']], 'comments' => 4, 'excerpt' => 'Start of it',
        ]]]);
        $this->document('anime_forum', 'anime:1:forum:all', ['topics' => [[
            'mal_id' => 21, 'url' => 'https://myanimelist.net/forum/?topicid=21', 'title' => 'Topic', 'date' => '2024-04-01T00:00:00+00:00', 'author_username' => 'poster', 'author_url' => 'https://myanimelist.net/profile/poster', 'comments' => 2,
            'last_comment' => ['url' => 'https://myanimelist.net/forum/?topicid=21&goto=lastpost', 'author_username' => 'replier', 'author_url' => 'https://myanimelist.net/profile/replier', 'date' => '2024-04-02T00:00:00+00:00'],
        ], [
            'mal_id' => 22, 'url' => 'https://myanimelist.net/forum/?topicid=22', 'title' => 'Quiet', 'date' => '2024-04-03T00:00:00+00:00', 'author_username' => 'poster', 'author_url' => 'https://myanimelist.net/profile/poster', 'comments' => 0, 'last_comment' => null,
        ]]]);

        $this->graphQL('{ anime(by: {malId: 1}) {
            news { edges { node { id malId title date forumUrl comments excerpt images { jpg { image } } author { id username url } } } }
            forumTopics { malId title date comments author { username } lastComment { url date author { username url } } } } }')
            ->assertExactJson(['data' => ['anime' => [
                'news' => ['edges' => [['node' => [
                    'id' => $this->gid('NewsArticle', 11), 'malId' => 11, 'title' => 'News', 'date' => '2024-03-01 00:00:00', 'forumUrl' => 'https://myanimelist.net/forum/?topicid=11', 'comments' => 4, 'excerpt' => 'Start of it',
                    'images' => ['jpg' => ['image' => 'https://cdn.myanimelist.net/n.jpg']], 'author' => ['id' => $this->gid('MyAnimeListUser', 'editor'), 'username' => 'editor', 'url' => 'https://myanimelist.net/profile/editor'],
                ]]]],
                'forumTopics' => [
                    ['malId' => 21, 'title' => 'Topic', 'date' => '2024-04-01 00:00:00', 'comments' => 2, 'author' => ['username' => 'poster'], 'lastComment' => ['url' => 'https://myanimelist.net/forum/?topicid=21&goto=lastpost', 'date' => '2024-04-02 00:00:00', 'author' => ['username' => 'replier', 'url' => 'https://myanimelist.net/profile/replier']]],
                    ['malId' => 22, 'title' => 'Quiet', 'date' => '2024-04-03 00:00:00', 'comments' => 0, 'author' => ['username' => 'poster'], 'lastComment' => null],
                ],
            ]]]);
        $this->assertSame([], $this->requested);
    }
}

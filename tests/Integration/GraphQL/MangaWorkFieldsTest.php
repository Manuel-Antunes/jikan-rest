<?php

namespace Tests\Integration\GraphQL;

use App\Models\Anime;
use App\Models\CachedDocument;
use App\Models\Manga;
use App\Providers\SourceHeartbeatProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Jikan\Exception\BadResponseException;
use Jikan\Model\Common\DateRange;
use Jikan\Model\Manga\Manga as JikanManga;
use Jikan\Parser\Manga\MangaParser;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\Concerns\UsesFakeWorkMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/** Query.manga and the fields of a Manga, and the Work fields both media share (a list mixing the two keeps them apart). */
class MangaWorkFieldsTest extends IntegrationTestCase
{
    use MakesGraphQLRequests;
    use UsesFakeWorkMyAnimeList;
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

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
        $this->searchIndexModelCleanupList = [Manga::class, Anime::class];
        Cache::flush();
        $this->forgetSourceHealth();
        // the truncation of UsesSyntheticMongoDbTransaction does not know manga_forum
        DB::table('manga_forum')->truncate();
    }

    private function stored(int $id, array $attributes = []): void
    {
        Manga::factory()->createOne(['mal_id' => $id, 'title' => "Manga {$id}", 'createdAt' => now(), 'modifiedAt' => now(), ...$attributes]);
    }

    private function jikanManga(int $id, string $title): JikanManga
    {
        $parser = \Mockery::mock(MangaParser::class)->shouldIgnoreMissing();
        $parser->shouldReceive('getMangaId')->andReturn($id);
        $parser->shouldReceive('getMangaURL')->andReturn("https://myanimelist.net/manga/{$id}");
        $parser->shouldReceive('getMangaTitle')->andReturn($title);
        $parser->shouldReceive('getPublished')->andReturn(new DateRange('Apr 3, 1998 to Apr 24, 1999'));

        return JikanManga::fromParser($parser);
    }

    private function citation(int $id, string $name): array
    {
        return ['mal_id' => $id, 'type' => 'people', 'name' => $name, 'url' => "https://myanimelist.net/people/{$id}"];
    }

    public function test_a_manga_is_found_by_mal_id_or_global_id_and_crawled_when_it_is_missing(): void
    {
        $this->stored(1);
        $this->givenMalServes(['getManga' => fn ($request) => str_contains($request->getPath(), 'manga/2')
            ? $this->jikanManga(2, 'Crawled 2')
            : new BadResponseException('Not found', 404)]);

        $this->graphQL('{ manga(by: {malId: 1}) { id malId title } }')
            ->assertExactJson(['data' => ['manga' => ['id' => $this->globalId('Manga', 1), 'malId' => 1, 'title' => 'Manga 1']]]);
        $this->graphQL('{ manga(by: {id: "'.$this->globalId('Manga', 1).'"}) { malId } }')->assertJsonPath('data.manga.malId', 1);
        $this->graphQL('{ manga(by: {malId: 2}) { title chapters } }')
            ->assertJsonPath('data.manga.title', 'Crawled 2');
        $this->assertSame(['getManga manga/2/'], $this->malRequests);

        $this->graphQL('{ manga(by: {malId: 99}) { id } }')
            ->assertJsonPath('data.manga', null)
            ->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND')
            ->assertJsonPath('errors.0.extensions.retryable', false);
        $this->graphQL('{ manga(by: {id: "'.$this->globalId('Anime', 1).'"}) { id } }')->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND');
        $this->graphQL('{ manga(by: {}) { id } }')->assertJsonPath('errors.0.extensions.validation', fn ($validation) => $validation !== []);
    }

    public function test_authors_and_serializations_are_stubs_of_the_citations_of_the_document(): void
    {
        $this->stored(1, [
            'authors' => [$this->citation(1867, 'Oda, Eiichiro')],
            'serializations' => [['mal_id' => 83, 'type' => 'manga', 'name' => 'Shounen Jump (Weekly)', 'url' => 'https://myanimelist.net/manga/magazine/83']],
        ]);
        $this->stored(2, ['authors' => [], 'serializations' => null]);

        $this->graphQL('{ manga(by: {malId: 1}) {
            authors { role person { id malId name url } }
            serializations { id malId name url }
        } }')->assertExactJson(['data' => ['manga' => [
            'authors' => [['role' => null, 'person' => ['id' => $this->globalId('Person', 1867), 'malId' => 1867, 'name' => 'Oda, Eiichiro', 'url' => 'https://myanimelist.net/people/1867']]],
            'serializations' => [['id' => $this->globalId('Magazine', 83), 'malId' => 83, 'name' => 'Shounen Jump (Weekly)', 'url' => 'https://myanimelist.net/manga/magazine/83']],
        ]]]);
        $this->graphQL('{ manga(by: {malId: 2}) { authors { role } serializations { id } } }')
            ->assertExactJson(['data' => ['manga' => ['authors' => [], 'serializations' => []]]]);
        $this->assertSame([], $this->malRequests);
    }

    public function test_characters_pictures_and_recommendations_are_connections_of_their_own_documents(): void
    {
        $this->stored(1);
        $entry = fn (int $id) => ['mal_id' => $id, 'url' => "https://myanimelist.net/manga/{$id}", 'title' => "Recommended {$id}", 'images' => ['jpg' => ['image_url' => "https://example.test/{$id}.jpg"]]];
        $this->givenMalServes([
            'getMangaCharacters' => [
                ['character' => ['mal_id' => 40, 'url' => 'https://myanimelist.net/character/40', 'name' => 'Luffy', 'images' => ['jpg' => ['image_url' => 'https://example.test/c40.jpg']]], 'role' => 'Main'],
                ['character' => ['mal_id' => 41, 'url' => 'https://myanimelist.net/character/41', 'name' => 'Zoro'], 'role' => 'Supporting'],
            ],
            'getMangaPictures' => [['jpg' => ['image_url' => 'https://example.test/p1.jpg']], ['jpg' => ['image_url' => 'https://example.test/p2.jpg']]],
            'getMangaRecommendations' => [['entry' => $entry(2), 'votes' => 3], ['entry' => $entry(3), 'votes' => 9]],
        ]);

        $this->graphQL('{ manga(by: {malId: 1}) {
            characters(first: 1) { totalCount pageInfo { hasNextPage } edges { role node { id name url images { jpg { image } } } } }
            pictures { totalCount edges { node { jpg { image } } } }
            recommendations { edges { votes node { id title imageUrl } } }
        } }')
            ->assertJsonPath('data.manga.characters.totalCount', 2)
            ->assertJsonPath('data.manga.characters.pageInfo.hasNextPage', true)
            ->assertJsonPath('data.manga.characters.edges', [['role' => 'Main', 'node' => ['id' => $this->globalId('Character', 40), 'name' => 'Luffy', 'url' => 'https://myanimelist.net/character/40', 'images' => ['jpg' => ['image' => 'https://example.test/c40.jpg']]]]])
            ->assertJsonPath('data.manga.pictures.edges.*.node.jpg.image', ['https://example.test/p1.jpg', 'https://example.test/p2.jpg'])
            ->assertJsonPath('data.manga.recommendations.edges', [
                ['votes' => 9, 'node' => ['id' => $this->globalId('Manga', 3), 'title' => 'Recommended 3', 'imageUrl' => 'https://example.test/3.jpg']],
                ['votes' => 3, 'node' => ['id' => $this->globalId('Manga', 2), 'title' => 'Recommended 2', 'imageUrl' => 'https://example.test/2.jpg']],
            ]);
        foreach (['characters', 'pictures', 'recommendations'] as $part) {
            $this->assertNotNull(CachedDocument::in("manga_{$part}")->where('request_hash', "manga:1:{$part}")->first());
        }
    }

    public function test_statistics_map_reading_and_plan_to_read_and_the_other_documents_come_from_their_own_keys(): void
    {
        $this->stored(1, ['external_links' => [['name' => 'Official', 'url' => 'https://example.test/m']], 'titles' => [['type' => 'Default', 'title' => 'One Piece']]]);
        $this->givenMalServes([
            'getMangaStats' => ['reading' => 11, 'completed' => 22, 'on_hold' => 3, 'dropped' => 4, 'plan_to_read' => 6, 'total' => 46, 'scores' => []],
            'getMangaMoreInfo' => 'Some more info.',
            'getMangaReviews' => $this->malResults([['mal_id' => 5, 'url' => 'https://myanimelist.net/reviews.php?id=5', 'score' => 7]]),
            'getMangaRecentlyUpdatedByUsers' => $this->malResults([['user' => ['username' => 'a'], 'score' => 6, 'status' => 'Reading', 'chapters_read' => 12]]),
            'getMangaForum' => [['mal_id' => 3, 'url' => 'https://myanimelist.net/forum/?topicid=3', 'title' => 'Ch. 1', 'comments' => 4]],
        ]);

        $this->graphQL('{ manga(by: {malId: 1}) {
            statistics { inProgress planned total scores { score } }
            moreInfo titles { title } externalLinks { name }
            reviews { edges { node { malId score } } }
            userUpdates { edges { node { score status } } }
            forumTopics(filter: CHAPTER) { malId comments }
        } }')->assertExactJson(['data' => ['manga' => [
            'statistics' => ['inProgress' => 11, 'planned' => 6, 'total' => 46, 'scores' => []],
            'moreInfo' => 'Some more info.',
            'titles' => [['title' => 'One Piece']],
            'externalLinks' => [['name' => 'Official']],
            'reviews' => ['edges' => [['node' => ['malId' => 5, 'score' => 7]]]],
            'userUpdates' => ['edges' => [['node' => ['score' => 6, 'status' => 'Reading']]]],
            'forumTopics' => [['malId' => 3, 'comments' => 4]],
        ]]]);
        $this->assertSame([
            'getMangaStats manga/1/jikan/stats',
            'getMangaMoreInfo manga/1/_/moreinfo',
            'getMangaReviews manga/1/jikan/reviews?spoiler=off&preliminary=on&sort=mostVoted&p=1',
            'getMangaRecentlyUpdatedByUsers manga/1/jikan/stats?show=0',
            'getMangaForum manga/1/_/forum?topic=episode',
        ], $this->malRequests);
        foreach (['stats' => 'manga:1:stats', 'reviews' => 'manga:1:reviews:1:mostVoted:0:1', 'userupdates' => 'manga:1:userupdates:1', 'forum' => 'manga:1:forum:episode', 'moreinfo' => 'manga:1:moreinfo'] as $collection => $key) {
            $this->assertNotNull(CachedDocument::in("manga_{$collection}")->where('request_hash', $key)->first(), $key);
        }

        $this->graphQL('{ manga(by: {malId: 1}) { forumTopics(filter: EPISODE) { malId } } }')->assertJsonPath('errors.0.path', ['manga', 'forumTopics']);
    }

    public function test_an_anime_and_a_manga_of_one_list_keep_their_documents_apart(): void
    {
        $this->stored(1);
        Anime::factory()->createOne(['mal_id' => 1, 'title' => 'Anime 1', 'createdAt' => now(), 'modifiedAt' => now()]);
        $this->givenMalServes([
            'getAnimeStats' => ['watching' => 1, 'completed' => 0, 'on_hold' => 0, 'dropped' => 0, 'plan_to_watch' => 2, 'total' => 3, 'scores' => []],
            'getMangaStats' => ['reading' => 7, 'completed' => 0, 'on_hold' => 0, 'dropped' => 0, 'plan_to_read' => 8, 'total' => 15, 'scores' => []],
        ]);

        $this->graphQL('{ _entities(representations: [{__typename: "Anime", malId: 1}, {__typename: "Manga", malId: 1}]) { ... on Work { title statistics { inProgress planned } } } }')
            ->assertJsonMissingPath('errors')
            ->assertExactJson(['data' => ['_entities' => [
                ['title' => 'Anime 1', 'statistics' => ['inProgress' => 1, 'planned' => 2]],
                ['title' => 'Manga 1', 'statistics' => ['inProgress' => 7, 'planned' => 8]],
            ]]]);
    }
}

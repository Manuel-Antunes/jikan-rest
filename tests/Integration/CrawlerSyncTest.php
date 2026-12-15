<?php

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Tests\Integration;

use App\Events\SourceHeartbeatEvent;
use App\Models\Anime;
use App\Models\CachedDocument;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Jikan\Exception\BadResponseException;
use Jikan\MyAnimeList\MalClient;
use Tests\Concerns\UsesFakeMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/**
 * The one crawl path of REST (and GraphQL): models by id, documents by canonical key. MyAnimeList is faked; the
 * database and the search index are real.
 */
final class CrawlerSyncTest extends IntegrationTestCase
{
    use UsesFakeMyAnimeList;
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    private const PICTURES = [['jpg' => ['image_url' => 'https://example.test/a.jpg']]];

    private function longAgo(): Carbon
    {
        return now()->subYear();
    }

    /** A MyAnimeList that is down: every request fails with a 503. */
    private function givenMalIsDown(): void
    {
        $client = \Mockery::mock(MalClient::class);
        $client->shouldReceive('getAnime', 'getAnimePictures')->andThrow(new BadResponseException('down', 503));
        $this->app->instance('JikanParser', $client);
    }

    /** MyAnimeList answers the pictures, and must be asked exactly `$expectedCalls` times. */
    private function givenPicturesScrapes(int $expectedCalls): void
    {
        $client = \Mockery::mock(MalClient::class);
        $client->shouldReceive('getAnimePictures')->times($expectedCalls)->andReturn(self::PICTURES);
        $this->app->instance('JikanParser', $client);
    }

    private function storedPictures(Carbon $modifiedAt): void
    {
        DB::table('anime_pictures')->insert([
            'request_hash' => 'anime:1:pictures',
            'createdAt' => $modifiedAt,
            'modifiedAt' => $modifiedAt,
            'pictures' => [['jpg' => ['image_url' => 'https://example.test/stored.jpg']]],
        ]);
    }

    public function test_the_first_fetch_of_an_item_not_stored_yet_answers200(): void
    {
        $this->givenMyAnimeListKnows([1 => 'Cowboy Bebop']);

        $this->get('/v4/anime/1')->assertOk()->assertJsonPath('data.title', 'Cowboy Bebop');
        $this->get('/v4/anime/1')->assertOk();
        $this->assertSame([1], $this->scraped);
    }

    public function test_the_first_fetch_of_a_sub_collection_not_stored_yet_answers200(): void
    {
        $this->givenPicturesScrapes(1);

        $this->get('/v4/anime/1/pictures')->assertOk()->assertJsonPath('data.0.jpg.image_url', 'https://example.test/a.jpg');
    }

    public function test_a_mal_not_found_is_negative_cached_and_answers_the_same404_every_time(): void
    {
        $this->givenMyAnimeListKnows([7 => null]);

        $first = $this->get('/v4/anime/7')->assertStatus(404)
            ->assertJson(['status' => 404, 'type' => 'BadResponseException', 'message' => 'Resource does not exist', 'error' => 'Not found']);
        $second = $this->get('/v4/anime/7')->assertStatus(404);

        $this->assertSame($first->json(), $second->json());
        $this->assertSame([7], $this->scraped, 'the second request must not ask MyAnimeList again');
    }

    public function test_an_expired_document_is_scraped_again_with_save_so_the_search_index_follows(): void
    {
        Anime::factory()->create(['mal_id' => 1, 'title' => 'Zzqx Stale', 'modifiedAt' => $this->longAgo(), 'createdAt' => $this->longAgo()]);
        $this->assertCount(1, Anime::search('Zzqx')->get());
        $this->givenMyAnimeListKnows([1 => 'Wxyv Fresh']);

        $this->get('/v4/anime/1')->assertOk()->assertJsonPath('data.title', 'Wxyv Fresh');

        $this->assertSame([1], $this->scraped);
        $this->assertSame(1, Anime::where('mal_id', 1)->count());
        $this->assertCount(1, Anime::search('Wxyv')->get());
        $this->assertCount(0, Anime::search('Zzqx')->get());
    }

    public function test_a_sub_collection_is_stored_under_its_canonical_key_and_not_scraped_twice(): void
    {
        $this->givenPicturesScrapes(1);

        $this->get('/v4/anime/1/pictures')->assertOk();
        $this->get('/v4/anime/1/pictures')->assertOk()->assertHeader('X-Request-Fingerprint');

        $this->assertSame(['anime:1:pictures'], DB::table('anime_pictures')->pluck('request_hash')->all());
    }

    public function test_a_document_can_be_resolved_without_a_request(): void
    {
        $calls = 0;
        $fetch = function (MalClient $jikan, ?int $page) use (&$calls) {
            $calls++;

            return ['results' => [['page' => $page]]];
        };
        $key = CachedDocument::key('users', 'Xinil', 'friends', 2);

        $this->assertSame('users:Xinil:friends:2', $key);
        $first = CachedDocument::resolve('users_friends', $key, $fetch, 2);
        $second = CachedDocument::resolve('users_friends', $key, $fetch, 2);

        $this->assertSame(1, $calls);
        $this->assertSame([['page' => 2]], $first->results);
        $this->assertSame($key, $second->request_hash);
    }

    public function test_a_mal_not_found_of_a_sub_collection_is_negative_cached_too(): void
    {
        $client = \Mockery::mock(MalClient::class);
        $client->shouldReceive('getAnimePictures')->once()->andThrow(new BadResponseException('404 on /anime/9/pictures', 404));
        $this->app->instance('JikanParser', $client);

        $this->get('/v4/anime/9/pictures')->assertStatus(404)->assertJsonPath('error', '404 on /anime/9/pictures');
        $this->get('/v4/anime/9/pictures')->assertStatus(404)->assertJsonPath('error', '404 on /anime/9/pictures');
    }

    public function test_mal_down_serves_the_stored_copy_of_a_model(): void
    {
        Event::fake([SourceHeartbeatEvent::class]);
        Anime::factory()->create(['mal_id' => 1, 'title' => 'Stored copy', 'modifiedAt' => $this->longAgo(), 'createdAt' => $this->longAgo()]);
        $this->givenMalIsDown();

        $this->get('/v4/anime/1')->assertOk()->assertJsonPath('data.title', 'Stored copy');
    }

    public function test_mal_down_without_a_copy_of_a_model_is_the_upstream_error_and_counts_once(): void
    {
        Event::fake([SourceHeartbeatEvent::class]);
        $this->givenMalIsDown();

        $this->get('/v4/anime/1')->assertStatus(500)->assertJson(['status' => 500, 'type' => 'UpstreamException', 'error' => 'down']);

        $this->assertCount(1, Event::dispatched(SourceHeartbeatEvent::class, fn ($e) => $e->health === SourceHeartbeatEvent::BAD_HEALTH));
    }

    public function test_mal_down_serves_the_stored_copy_of_a_sub_collection(): void
    {
        Event::fake([SourceHeartbeatEvent::class]);
        $this->storedPictures($this->longAgo());
        $this->givenMalIsDown();

        $this->get('/v4/anime/1/pictures')->assertOk()->assertJsonPath('data.0.jpg.image_url', 'https://example.test/stored.jpg');
    }

    public function test_mal_down_without_a_copy_of_a_sub_collection_is_the_upstream_error_and_counts_once(): void
    {
        Event::fake([SourceHeartbeatEvent::class]);
        $this->givenMalIsDown();

        $this->get('/v4/anime/1/pictures')->assertStatus(500)->assertJson(['type' => 'UpstreamException', 'error' => 'down']);

        $this->assertCount(1, Event::dispatched(SourceHeartbeatEvent::class, fn ($e) => $e->health === SourceHeartbeatEvent::BAD_HEALTH));
    }
}

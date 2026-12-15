<?php

namespace Tests\Integration;

use Illuminate\Support\Facades\DB;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\User\UserAnimeListRequest;
use Jikan\Request\User\UserMangaListRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/** REST bugs found by the offline route crawl (RouteSmokeCrawlTest). */
class RestRegressionsTest extends IntegrationTestCase
{
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    #[DataProvider('randomRoutes')]
    public function test_random_answers_404_when_nothing_is_indexed(string $uri): void
    {
        $this->get($uri)->assertNotFound();
    }

    public static function randomRoutes(): array
    {
        return array_map(fn ($r) => ["/v4/random/$r"], ['anime', 'manga', 'characters', 'people', 'users']);
    }

    public function test_recently_online_users_answers_200(): void
    {
        $client = \Mockery::mock(MalClient::class);
        $client->shouldReceive('getRecentOnlineUsers')->once()->andReturn([]);
        $this->app->instance('JikanParser', $client);

        $this->get('/v4/users/recentlyonline')->assertOk()->assertJson(['data' => []]);
    }

    public function test_anime_list_status_reaches_the_parser_as_the_myanimelist_number(): void
    {
        $path = null;
        $client = \Mockery::mock(MalClient::class);
        $client->shouldReceive('getUserAnimeList')->once()->andReturnUsing(function (UserAnimeListRequest $r) use (&$path) {
            $path = $r->getPath();

            return [];
        });
        $this->app->instance('JikanParser', $client);

        $this->get('/v4/users/Xinil/animelist/watching')->assertOk()->assertJson(['data' => []]);
        $this->assertStringContainsString('status=1', $path);
    }

    public function test_empty_manga_list_is_stored_as_a_manga_list_and_answers_200(): void
    {
        $path = null;
        $client = \Mockery::mock(MalClient::class);
        $client->shouldReceive('getUserMangaList')->once()->andReturnUsing(function (UserMangaListRequest $r) use (&$path) {
            $path = $r->getPath();

            return [];
        });
        $this->app->instance('JikanParser', $client);

        $this->get('/v4/users/Xinil/mangalist/plantoread')->assertOk()->assertJson(['data' => []]);
        $this->assertStringContainsString('status=6', $path);

        $stored = (array) DB::connection('mongodb')->table('users_mangalist')->first();
        $this->assertSame('users:Xinil:mangalist:'.sha1($path), $stored['request_hash'] ?? null);
        $this->assertArrayHasKey('manga', $stored);
        $this->assertArrayNotHasKey('anime', $stored);
    }
}

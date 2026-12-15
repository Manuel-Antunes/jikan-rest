<?php

namespace Tests\Integration;

use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/**
 * Offline smoke crawl of every registered GET /v4 route (the route table, not a hand-kept list). MyAnimeList answers 404
 * and the database is empty, so no route may answer 5xx or throw. It asserts "no server error", not payloads (the
 * per-controller tests do that): the net under refactors of the REST internals.
 */
class RouteSmokeCrawlTest extends IntegrationTestCase
{
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    private const PARAMS = ['id' => 1, 'episodeId' => 1, 'username' => 'Xinil', 'year' => 2024, 'season' => 'winter'];

    /** Optional segments are dropped from the crawl; these reach the branches the bare URLs do not. */
    private const EXTRA_URLS = [
        '/v4/anime?q=bebop&order_by=score&sort=desc',
        '/v4/producers?q=studio&order_by=favorites&sort=desc',
        '/v4/anime?q=bebop&order_by=scored_by&sort=desc',
        '/v4/manga?q=berserk&order_by=scored_by&sort=desc',
        '/v4/schedules/monday',
        '/v4/users/Xinil/animelist/watching',
        '/v4/users/Xinil/animelist?aired_from=1990-01-01&aired_to=2030-01-01',
        '/v4/users/Xinil/mangalist/reading',
        '/v4/users/Xinil/mangalist?published_from=1990-01-01&published_to=2030-01-01',
        '/v4/users/Xinil/history/anime',
    ];

    /**
     * Routes that fail today (found by this crawl). The test pins them: a route that starts working fails the test
     * until it is removed here, so the list can only shrink.
     */
    private const KNOWN_BROKEN = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->mockJikanParserWith404RespondingUpstream();
    }

    /** @return list<string> */
    private function crawlableUris(): array
    {
        $uris = [];
        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (in_array('GET', $route->methods(), true) && str_starts_with($route->uri(), 'v4')) {
                $uris[] = $this->fill($route);
            }
        }
        sort($uris);

        return $uris;
    }

    private function fill(LaravelRoute $route): string
    {
        $uri = preg_replace('#/\{[^}]+\?\}#', '', '/'.$route->uri());

        return preg_replace_callback('#\{([^}]+)\}#', function (array $m) use ($route) {
            $this->assertArrayHasKey($m[1], self::PARAMS, "{$route->uri()} has an unmapped parameter {$m[1]}: add a fixture to PARAMS.");

            return (string) self::PARAMS[$m[1]];
        }, $uri);
    }

    public function test_the_crawl_covers_the_whole_route_table(): void
    {
        // the crawl must not silently shrink if the routes are reorganised (104 today)
        $this->assertGreaterThanOrEqual(100, count($this->crawlableUris()));
    }

    public function test_no_route_returns_a_server_error(): void
    {
        $failures = [];
        foreach ([...$this->crawlableUris(), ...self::EXTRA_URLS] as $uri) {
            try {
                $response = $this->get($uri);
                // a 502 is the app deliberately reporting that MyAnimeList (faked here) failed, not a bug
                $upstream = $response->getStatusCode() === 502;
                if ($response->getStatusCode() >= 500 && ! $upstream) {
                    $cause = $response->exception ? $response->exception::class.': '.$response->exception->getMessage() : $response->getContent();
                    $failures[$uri] = "{$response->getStatusCode()}  ".substr((string) $cause, 0, 300);
                }
            } catch (\Throwable $e) {
                $failures[$uri] = 'threw  '.$e::class.': '.substr($e->getMessage(), 0, 300);
            }
        }

        $unexpected = array_diff_key($failures, self::KNOWN_BROKEN);
        $this->assertSame([], $unexpected, 'Routes failing: '.json_encode($unexpected, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $fixed = array_keys(array_diff_key(self::KNOWN_BROKEN, $failures));
        $this->assertSame([], $fixed, 'These routes work now: remove them from KNOWN_BROKEN.');
    }
}

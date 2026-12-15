<?php

namespace Tests\Unit\Http;

use App\Http\Middleware\MicroCaching;
use App\Support\JikanConfig;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * The micro-caching middleware answers a repeated GET from a short-lived cache keyed by the request URI.
 * These tests drive it directly, without a route. Note: routes/api.php puts it on every /v4 route, and with MICROCACHING=true
 * the random endpoints are excluded by their controller action (see testTheRandomEndpointsAreNeverAnsweredFromTheCache).
 */
final class MicroCachingTest extends TestCase
{
    /** @var string[] the uris that reached the "controller" */
    private array $handled = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array', 'jikan.micro_caching_expire' => 60]);
        Cache::flush();
        $this->handled = [];
    }

    private function middleware(bool $enabled = true): MicroCaching
    {
        return new MicroCaching(new JikanConfig(['micro_caching_enabled' => $enabled]));
    }

    /** Sends a request through the middleware; the "controller" answers with $body (as json) and records the call. */
    private function send(string $uri, array $body = ['data' => 'fresh'], bool $enabled = true, array $headers = [], ?Request $request = null): Response
    {
        $request ??= Request::create($uri);
        foreach ($headers as $name => $value) {
            $request->headers->set($name, $value);
        }

        return $this->middleware($enabled)->handle($request, function (Request $request) use ($body) {
            $this->handled[] = $request->getRequestUri();

            return response()->json($body + ['n' => count($this->handled)]);
        });
    }

    public function test_a_disabled_middleware_lets_every_request_through_and_caches_nothing(): void
    {
        $this->send('/v4/anime/1', enabled: false);
        $this->send('/v4/anime/1', enabled: false);

        $this->assertSame(['/v4/anime/1', '/v4/anime/1'], $this->handled);
        $this->assertFalse(Cache::has(sha1('request:anime:'.sha1('/v4/anime/1'))));
    }

    public function test_the_first_request_runs_the_controller_and_the_repeat_is_answered_from_the_cache(): void
    {
        $first = $this->send('/v4/anime/1');
        $second = $this->send('/v4/anime/1');

        $this->assertSame(['/v4/anime/1'], $this->handled, 'the controller ran once');
        $this->assertSame(['data' => 'fresh', 'n' => 1], $first->getData(true));
        $this->assertSame(['data' => 'fresh', 'n' => 1], $second->getData(true), 'the repeat has the first answer, not a new one');
        $this->assertSame(200, $second->getStatusCode());
    }

    public function test_the_cached_answer_drops_the_meta_and_links_entries_but_the_first_one_keeps_them(): void
    {
        $body = ['data' => 'x', 'meta' => ['generated' => 'now'], 'links' => ['self' => '/v4/anime/1']];

        $first = $this->send('/v4/anime/1', $body);
        $second = $this->send('/v4/anime/1', $body);

        $this->assertArrayHasKey('meta', $first->getData(true));
        $this->assertArrayHasKey('links', $first->getData(true));
        $this->assertArrayNotHasKey('meta', $second->getData(true));
        $this->assertArrayNotHasKey('links', $second->getData(true));
        $this->assertSame('x', $second->getData(true)['data']);
    }

    public function test_each_uri_with_its_query_string_is_cached_on_its_own(): void
    {
        $this->send('/v4/anime?page=1');
        $this->send('/v4/anime?page=2');
        $this->send('/v4/anime/2');
        $this->send('/v4/anime?page=1');
        $this->send('/v4/manga/2');
        $this->send('/v4/anime/2');

        $this->assertSame(['/v4/anime?page=1', '/v4/anime?page=2', '/v4/anime/2', '/v4/manga/2'], $this->handled);
    }

    public function test_the_cached_answer_expires_after_the_configured_time(): void
    {
        Carbon::setTestNow('2026-01-01 00:00:00');
        $this->send('/v4/anime/1');

        Carbon::setTestNow('2026-01-01 00:00:59');
        $this->send('/v4/anime/1');
        $this->assertCount(1, $this->handled, 'still cached after 59 seconds');

        Carbon::setTestNow('2026-01-01 00:01:01');
        $this->send('/v4/anime/1');
        $this->assertCount(2, $this->handled, 'expired after 61 seconds');

        Carbon::setTestNow();
    }

    public function test_sending_the_app_key_in_the_auth_header_bypasses_the_cache_both_ways(): void
    {
        $key = 'base64:test-key';
        config(['app.key' => $key]);

        $this->send('/v4/anime/1', headers: ['auth' => $key]);
        $this->send('/v4/anime/1', headers: ['auth' => $key]);
        $this->assertCount(2, $this->handled, 'never answered from the cache');

        // ... and it left nothing behind for the others either
        $this->send('/v4/anime/1');
        $this->assertCount(3, $this->handled);
        // a wrong key is an ordinary request
        $this->send('/v4/anime/1', headers: ['auth' => 'wrong']);
        $this->assertCount(3, $this->handled);
    }

    public function test_requests_with_fewer_than_two_path_segments_are_not_cached(): void
    {
        $this->send('/');
        $this->send('/');
        $this->send('/v4');
        $this->send('/v4');

        $this->assertSame(['/', '/', '/v4', '/v4'], $this->handled);
    }

    public function test_an_answer_that_is_not_json_is_passed_on_and_not_cached(): void
    {
        $plain = fn () => new \Illuminate\Http\Response('<html>', 200);
        $middleware = $this->middleware();
        $calls = 0;

        $first = $middleware->handle(Request::create('/v4/page'), function () use (&$calls, $plain) {
            $calls++;

            return $plain();
        });
        $middleware->handle(Request::create('/v4/page'), function () use (&$calls, $plain) {
            $calls++;

            return $plain();
        });

        $this->assertSame('<html>', $first->getContent());
        $this->assertSame(2, $calls);
    }

    /** The request as the router would hand it to the middleware: matched against the real route table. */
    private function routed(string $uri): Request
    {
        $request = Request::create($uri);
        $route = app('router')->getRoutes()->match($request);
        $request->setRouteResolver(fn () => $route);

        return $request;
    }

    public function test_the_random_endpoints_are_never_answered_from_the_cache(): void
    {
        foreach (['anime', 'manga', 'characters', 'people', 'users'] as $kind) {
            $uri = "/v4/random/{$kind}";

            $this->send($uri, request: $this->routed($uri));
            $this->send($uri, request: $this->routed($uri));
        }

        $this->assertCount(10, $this->handled, 'every random request reached the controller');
    }

    public function test_other_routed_requests_are_still_cached(): void
    {
        $this->send('/v4/anime/1', request: $this->routed('/v4/anime/1'));
        $this->send('/v4/anime/1', request: $this->routed('/v4/anime/1'));
        // a closure route has no controller to exclude
        $closure = Request::create('/v4/anime/2');
        $closure->setRouteResolver(fn () => new Route('GET', '/v4/anime/2', fn () => 'x'));
        $this->send('/v4/anime/2', request: $closure);

        $this->assertSame(['/v4/anime/1', '/v4/anime/2'], $this->handled);
    }
}

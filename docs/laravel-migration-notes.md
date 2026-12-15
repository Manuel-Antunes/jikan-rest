# Laravel 13 migration notes (Phase A)

> Historical notes of the Lumen → Laravel 13 move. Since then the repositories, `DefaultCachedScraperService`,
> `CachedData` and the search-service hierarchy were removed (Eloquent models, `HasCrawlerSync`, `CachedDocument` and two
> Scout engines replaced them) and the GraphQL plan below was superseded by `MIGRATION_PLAN.md`.

Decisions taken while finishing the Lumen → Laravel 13 runtime migration described in the
first integration plan (superseded by `MIGRATION_PLAN.md`). Each item follows the plan's rule: port the Lumen
responsibility, or document why a Lumen-only piece was removed.

## Dependency resolution

- **`jikan-me/jikan` v4 → v5.** The v4 line depends on `fabpot/goutte`, which caps
  `symfony/mime` and `symfony/http-client` at ^6.0 while `laravel/framework` ^13 requires ^7.4|^8.0 —
  the two cannot resolve together. v5.0.0 replaces Goutte with Symfony components (^8) and keeps
  `MalClient` and all its request classes working as before (checked against the package's
  `UPGRADING.md`). The retained source uses none of the removed v5 classes (`getLicensors()` on cards,
  `NewsList`, `GoutteWrapper`, `MangaReviewer*`, `fromParser()`, `SEARCH_MANGA_NOVEL`, `TypeError`
  catches), so the retained request/handler path is unchanged. `symfony/http-client` is now ^8.0.
- **`jenssegers/mongodb` → `mongodb/laravel-mongodb` ^5.0.** Same code, official package name (the
  jenssegers package is flagged abandoned and points at this one). The namespace moved from
  `Jenssegers\Mongodb\*` to `MongoDB\Laravel\*`; the app references were rewritten in the model base,
  repositories, search service, guards and one unit test. Two behavior notes: `raw(Closure)` now hands
  the callback the native `\MongoDB\Collection` (the old `Jenssegers\Mongodb\Collection` wrapper is
  gone), and when the callback returns a cursor the Eloquent builder hydrates it into models, so
  `scopeRandom()->first()` keeps returning models. `MongodbServiceProvider` → `MongoDBServiceProvider`
  is auto-discovered.
- **`typesense/laravel-scout-typesense-driver` removed.** No release supports Laravel 13 (the newest,
  v5.2.10, caps `illuminate/*` at ^12). The raw `typesense/typesense-php` client stays (the model
  schema descriptors use it), but the Scout typesense engine path is unavailable: `SCOUT_DRIVER=typesense`
  fails loudly at resolution instead of silently degrading. `matchish/laravel-scout-elasticsearch` ^7.15
  remains the search-engine alternative, and the default `null` driver keeps Mongo search. The
  `TypesenseDocument` interface was dropped from `JikanApiSearchableModel` (the interface class no longer
  loads); the schema helper methods stay.
- **Lumen-only packages removed:** `laravel/lumen-framework`, `pushrbx/lumen-roadrunner`,
  `darkaonline/swagger-lume`, `flipbox/lumen-generator`, `laravel/legacy-factories`, `vlucas/phpdotenv`
  (provided by the framework), `ocramius/package-versions` (abandoned; replaced by
  `jean85/pretty-package-versions`, already a Sentry dependency), `fabpot/goutte`/`amphp/http-client`
  (unused once jikan v5 lands), `symfony/yaml`, `illuminate/redis` (in the framework), `ext-pcntl`.
- **`spatie/laravel-data` v3 → v4** and **`spatie/laravel-enum` → ^3.3**: both support Laravel 13.
  v4 changed `prepareForPipeline()` to an `array` signature (the `PreparesData` trait was ported), and
  its service provider binds every `Data` class to `Data::from($request)` via `beforeResolving`, which
  is what feeds controller-injected commands; `MapRouteParametersDataPipe` still maps route parameters
  onto DTO properties.
- **Redis client:** `config/database.php` now reads `env('REDIS_CLIENT', 'predis')`. The Laravel 13 docs
  recommend the phpredis PECL extension in production; predis stays the default because it needs no
  extension (the local dev machine has no phpredis). `Predis\Connection\ConnectionException` handling in
  the exception handler is unchanged.

## Bootstrap port (Lumen → Laravel 13)

- `bootstrap/app.php` uses `Application::configure()` with the `api` routing group and an empty API
  prefix: the old Lumen app was stateless (no cookies, sessions or CSRF), and the default `api` group
  carries only `SubstituteBindings`, which preserves that behavior. The `web` group would add
  `EncryptCookies`/`StartSession` the old app never had.
- `JIKAN_PARSER_VERSION` is defined in `bootstrap/app.php` and `bootstrap/tests.php` from
  `Jean85\PrettyVersions`.
- Middleware aliases (`microcaching`, `source-health-monitor`, `cache-ttl`) are registered in
  `withMiddleware`. CORS keeps its `CORS_MIDDLEWARE`
  env gate through `config/cors.php` (`paths` empty when disabled) and the framework's default
  `HandleCors` — the Lumen `CorsMiddleware` wrapper (which existed only to re-wrap responses for
  Lumen's response factory) was removed.
- `AppServiceProvider` now also creates the bindings the Lumen bootstrap made by hand: `HttpClient`
  (Symfony, `SOURCE_TIMEOUT`), `JikanParser` (`MalClient`), `SerializerV4` (`SerializerFactory::createV4`)
  and the `ExceptionHandler` → `App\Exceptions\Handler` singleton. The Sentry scope tags (REPORTING env)
  moved into its `boot()`. The mediator contextual binding closure no longer type-hints
  `Laravel\Lumen\Application`.
- `App\Exceptions\Handler` extends `Illuminate\Foundation\Exceptions\Handler`; the Jikan/Guzzle/Predis/
  Symfony error mapping and `GithubReport` behavior are preserved (`GithubReport` now reads the parser
  version from PrettyVersions).
- `App\User` uses `Illuminate\Foundation\Auth\Access\Authorizable` instead of the Lumen trait.
- `App\Console\Kernel` was removed: Laravel 13 auto-discovers `app/Console/Commands` (the indexers and
  `cache:remove` register without it) and the daily schedule moved to `routes/console.php`
  (`Schedule::command(...)->daily()`).
- `App\Providers\EventServiceProvider` and `App\Listeners\PsrWorkerErrorListener` were removed: their
  only mapping was the RoadRunner `LoopErrorOccurredEvent`, and RoadRunner is gone.
  `SourceHeartbeatProvider` extends `Illuminate\Support\ServiceProvider` and subscribes
  `SourceHeartbeatEvent` in `boot()`; the heartbeat files live on the `local` disk
  (`config/filesystems.php`, `storage/app`), as before.
- `config/roadrunner.php` and `config/swagger-lume.php` were removed (Lumen-only). The OpenAPI
  annotations in the controllers are docblock-only and do not load at runtime, so dropping
  `zircote/swagger-php`/`darkaonline/swagger-lume` does not change REST behavior; the swagger UI was a
  Lumen tool and is out of scope for the federation subgraph.

## Routes

- `routes/web.v4.php` was converted from Lumen `$router` syntax to the `Route` facade and is loaded by
  `routes/api.php` inside `Route::prefix('v4')->namespace('App\Http\Controllers\V4DB')->middleware(...)`.
  String actions (`'AnimeController@main'`) keep working through the group namespace.
- Inline regex parameters (`anime/{id:[0-9]+}`) are kept: Symfony compiles `{name:pattern}` correctly
  and `$request->route('id')` returns the matched value, which is what `MapRouteParametersDataPipe`
  feeds into the DTOs.
- `HttpHelper::getRouteName` reads the Laravel action name (`Controller@method`) instead of the Lumen
  `route()[1]['uses']` array, keeping the `config/jikan.php` per-endpoint cache TTL keys unchanged.
- The root JSON route and the discontinued v1/v2/v3 responses live in `routes/api.php`.

## Tests (PHPUnit 9 → 12)

- `Tests\TestCase` extends `Illuminate\Foundation\Testing\TestCase`; `createApplication()` boots the
  console kernel (provider registration), then rebinds the throwing MAL mock client, the test exception
  handler, the test database and micro-caching off — the same guarantees as the Lumen harness.
  `MakesHttpRequestsEx` keeps `getJsonResponse()` (backed by a `lastResponse` property) and relies on
  the framework's `getJson`.
- Data providers are now static methods with `#[DataProvider]` attributes (PHPUnit 10+ removed the
  annotation and non-static providers); `assertStatus`/`seeJsonStructure` call sites became
  `assertStatus`/`assertJsonStructure`.
- `Tests\IntegrationTestListener` was removed: PHPUnit 10+ deleted the `TestListener` API. Its
  `migrate:fresh` for the integration suite now runs once from `Tests\TestCase::setUp` (first test in
  `Tests\Integration\*`); per-test isolation still comes from `SyntheticMongoDbTransaction`.
- **ext-mongodb 2.x is strict about `UTCDateTime` arguments** (integer or object only). The float
  `Carbon::getPreciseTimestamp(3)` and the `format('Uv')` strings that ext-mongodb 1.x accepted are now
  cast to `(int)` in `DefaultCachedScraperService`, the factories and the tests.
- Integration tests need MongoDB (`jikan_tests`); they were not run in this environment (no Docker).

## Gate A status

`composer install --no-interaction`, Laravel boot (`artisan route:list`), DI resolution of the parser,
mediator, serializer and repositories, the root REST endpoint, the 29 unit tests and the 4 feature
smoke tests all pass without calling the public Jikan API (the test harness throws on any HTTP client
call). Indexer commands register separately from HTTP requests.

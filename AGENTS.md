# anime-federation Agents Documentation

## Project Overview
A federated anime GraphQL service (Jikan catalog on Laravel 13 + Lighthouse) that provides API access to MyAnimeList data.

## Key Areas

### Architecture
- **Laravel 13** application with MongoDB ODM
- **nuwave/lighthouse** for GraphQL layer
- **Spatie Laravel Data** v4 for the REST DTOs (validated input of each `app/Features` handler; the Mediator still routes them)
- **Eloquent Active Record** over MongoDB: no repositories. Queries are model scopes (`Anime::query()->topAiring()`), scraped
  documents are models: `HasCrawlerSync` (`Model::resolveFresh($id)` / `resolveFreshMany($ids)`: read, crawl only what is
  missing or expired under a `Cache::lock`, negative-cache MAL 404s, serve the stale copy when MAL is down, `save()` so Scout
  reindexes) and `CachedDocument::resolve($collection, $key, $fetch)` for sub-resources without a model, stored under canonical
  keys (`anime:{id}:pictures`, `anime:{id}:episodes:{page}`...; the anime ones live in `App\Support\AnimeDocuments`, shared by
  REST and GraphQL). Models use `$guarded = []` (attributes come from our scraper, never from request input)
- **Laravel Scout** for search (Typesense or MongoDB $text, both as Scout engines)
- **Custom indexer commands** for data scraping and indexing

### Directory Structure
- `app/` - Core application code (models, DTOs, Features, Providers, Services, Concerns)
- `app/Console/Commands/Indexer/` - Indexer commands (AnimeIndexer, HarvestIndexer, ItemsIndexer)
- `app/Http/Controllers/V4DB/` - V4 API controllers
- `app/Services/Search/` - the two Scout engines
- `app/GraphQL/` - Lighthouse resolvers by convention: `Queries/`, `Types/<Type>/<Field>`, `Entities/` (federation), `BatchLoaders/`, `Directives/` (`@hydrate`), `Validators/`
- `app/Providers/` - Service providers
- `routes/` - Route definitions (api.php, console.php, web.v4.php)
- `config/` - Configuration files
- `database/` - Migrations and seed data
- `tests/` - Unit and integration tests

### Indexer Commands
- `indexer:anime` - Index all anime from MAL (with --failed, --resume, --reverse, --index, --delay options)
- `indexer:manga` - Index all manga from MAL
- `indexer:producers` - Index all producers from MAL
- `indexer:genres` - Index anime/manga genres
- `indexer:incremental` - Incremental indexing with resume and failed entry support
- `indexer:harvest` - Phase A: Harvest character/people IDs from anime/manga data
- `indexer:items` - Generic indexer for anime|manga|character|people

### Search
- Search is plain Scout: `Model::search($q)->query(fn ($q) => $q->filter($params))->orderBy(..)->paginate()`, whatever the driver
  (`SearchRequestHandler`). A listing without `q` (or with `letter`) never touches the engine.
- `SCOUT_DRIVER=mongo` (default; the legacy `null`/`none` mean `mongo`): `App\Services\Search\MongoTextEngine`, MongoDB `$text`
  ordered by `order_by`, then relevance
- `SCOUT_DRIVER=typesense`: `App\Services\Search\JikanTypesenseEngine` (Scout's engine + relevance tuning, analytics and
  page-only pagination). Filters on `filterable` fields (config/scout.php) run in Typesense, the other REST filters run on the
  Mongo documents and then the hits (at most `max_total_results`) are filtered and paged in the engine.
- Fields `order_by` can sort a Typesense search by must be declared in the model's `collection-schema` (`$sortable` in config/scout.php);
  changing the schema needs `scout:flush` + a re-import; `search:doctor` (`nx run anime-federation:search-doctor`)
  reports a collection behind the config or the database
- Negative cache for missing IDs: `SCRAPE_MISS_TTL` = 60s default

### GraphQL (Lighthouse 6, Apollo Federation 2.7)
- Contract: `graphql/schema.graphql` (links and `#import`s) + one file per family: `common`, `works`, `people`, `catalog`,
  `community`, each with its own `extend type Query`. Lighthouse-only directives (`@rename`, `@globalId`,
  `@hydrate`, `@rules`, `@validator`) stay out of the federation SDL; the gateway consumes `print-schema`'s output, never the raw files
- Ids: `id: ID! @globalId` (`base64("Anime:21")`, never shared by an anime and a manga) plus `malId: Int!`; `Anime`/`Manga`
  have two keys, `@key(fields: "id") @key(fields: "malId")` (desu-api references by `malId`). One lookup root: `anime(by: {id | malId})`;
  every `*By` input is `@oneOf` (exactly one key), which `OneOfDirective` + `OneOfTypeRegistry` make Lighthouse honour
- `@hydrate` (on the type) loads a node's document only when a selected field needs it, one batch per query level: citations
  (relations, recommendations) and `_entities` are stubs that cost no I/O until then. Sub-resources (`characters`, `pictures`,
  `recommendations`, `episodeList`) batch through `AnimePartLoader`. `animes`/`searchAnimes` read MyAnimeList's top/search pages
  first (feeds in `catalog_feeds`, `CACHE_FEED_EXPIRE`) and fall back to the local catalog / Scout
- Errors: `CatalogNotFoundException` → `NOT_FOUND` with `retryable` on the field that needed the data

### Caching
- Microcaching: configurable via `MICROCACHING` flag and `MICROCACHING_EXPIRE`
- Cache TTLs: `CACHE_DEFAULT_EXPIRE`, `CACHE_SEARCH_EXPIRE`, etc.
- Default store: `CACHE_STORE`, else the legacy `CACHE_DRIVER`, else `file` (`array` in tests)
- Locks and the negative cache need a store shared between instances (`redis`) wherever more than one instance runs

### Rate Limiting
- None in the app. The subgraph sits behind the desu gateway, so every request comes from the gateway's address and a
  per-IP limit would throttle everyone at once; limit at the gateway. (The old `RATE_LIMIT_PER_MINUTE` limiter returned
  a string instead of a `Limit` and was never attached to a route; it was removed.)

### Heartbeat/Source Health
- MyAnimeList heartbeat monitoring with failover support, stored in MongoDB (`failovers` events, `failovers_meta` lock and
  last-downtime documents) so every instance shares it and nothing touches the filesystem
- `SOURCE_BAD_HEALTH_THRESHOLD`: events needed in the `SOURCE_BAD_HEALTH_RANGE` window before a score of 0.25 or less
  enables failover; `SOURCE_GOOD_HEALTH_SCORE`: the score that lifts it again, checked `SOURCE_BAD_HEALTH_RECHECK` s after
- `SOURCE_HEARTBEAT_INTERVAL` (default 1 s): good events are written at most once per interval per PHP process; bad events
  are never debounced. In tests, toggle failover with `SourceHeartbeatProvider::setFailoverLock(time())` / `clearFailoverLock()`
- The `SOURCE_BAD_HEALTH_*` keys in `config/jikan.php` have no default (null when the env var is unset); the provider falls back to 30 s / 50 events / 10 s

### API Versions
- `/v1`, `/v2`, `/v3`: Discontinued versions (return 400)
- `/v4`: Current API version with full feature set
- Root `/`: System status and info

## Tooling (Nx targets, from the monorepo root: `pnpm nx run anime-federation:<target>`)
- `install`, `serve`, `migrate` (`--configuration=fresh`), `seed`, `listen`, `pail`
- `test` (unit suite, cached), `test-integration` (starts Mongo + Typesense through Testcontainers), `coverage` (xdebug, text
  summary + `target/coverage/clover.xml`, both suites)
- `print-schema`: `lighthouse:print-schema --federation` to `dist/schema.graphql` (cached on `graphql/**` and `app/GraphQL/**`)
- `openapi`: `l5-swagger:generate` builds `storage/api-docs/api-docs.json` from the `#[OA\...]` attributes in `app/Http`, `app/Enums`, `app/Dto` (no docs UI routes are served; `API_DESCRIPTION` lives in `config/l5-swagger.php`)
- `format` (Pint, writes), `lint` (Pint `--test`, part of the monorepo's `pnpm lint`),
  `typecheck` (PHPStan level 5 via Larastan over `app/`, part of `pnpm typecheck`; `phpstan-baseline.neon` holds the legacy findings, regenerate it with
  `vendor/bin/phpstan analyse --generate-baseline phpstan-baseline.neon` only after fixing, never to hide new ones)
- Never run `php artisan config:cache`/`optimize` here: the integration bootstrap passes the Testcontainers URI through
  `putenv`, a cached config ignores it and `RefreshDatabase` would drop the real database
- `tests/Integration/RouteSmokeCrawlTest` calls every registered GET `/v4` route with a 404 MyAnimeList; its `KNOWN_BROKEN`
  list pins the routes that 5xx today and can only shrink. `ParserShapePersistenceTest` fakes only the parser client

## Deploying on Vercel (`vercel-php@0.8.0`, PHP 8.4; community runtime, untested)
- Files: `vercel.json` (everything to `api/index.php`), `api/index.php` (boots `public/index.php`), `api/php.ini` (`extension=mongodb`;
  extensions are opt-in). The runtime installs with `composer install --no-dev --no-scripts`
- `VERCEL` is set by the platform; `bootstrap/app.php` then uses `/tmp/storage` as the storage path (logs, views, file cache),
  puts the package/service/config/route/event caches and the Lighthouse schema cache (`LIGHTHOUSE_SCHEMA_CACHE_PATH`) in
  `/tmp`, and logs to `stderr`. All of it is rebuilt on every cold start (a deploy-time schema cache is not built)
- Env to set in the project: `APP_KEY`, `APP_ENV=production`, `MONGODB_URI` + `MONGODB_DATABASE`, `CACHE_STORE=redis` with
`REDIS_URL` (`rediss://` for TLS; the Vercel Upstash store's `KV_URL` is read too), `SCOUT_DRIVER=typesense` with `TYPESENSE_HOST`/`PORT`/`PROTOCOL`/`API_KEY`, and the `SOURCE_*` keys of `.env.dist`
- OPEN RISK: not deployed and not verified. The runtime's `mongodb` extension version on PHP 8.4 is unknown, and `composer.lock`
  needs `ext-mongodb ^2.5` (`mongodb/mongodb` 2.5.2); the only public instance seen with it loaded ran PHP 8.2 with 1.15.1. Only a
  test deploy can confirm it. The runtime's README itself recommends a container runtime for new projects
- `.vercelignore` keeps `vendor/`, tests, caches and build outputs out of the upload
- `afterResponse` jobs (episode synopsis) may not run after the response on `php -S`-based runtimes: verify on the test deploy

## Common Tasks

### Adding a new endpoint or GraphQL field
See `docs/RECIPE_ADD_ENDPOINT.md` (REST handler on a model or a `CachedDocument`; GraphQL field with `@rename`, a
`Types/<Type>/<Field>` resolver or a batch loader).

### Debugging search issues
1. Check `SCOUT_DRIVER` env variable
2. Verify TypeSense/MongoDB connection
3. Check `config/scout.php` model settings
4. Look at search logs in `storage/logs/`

### Indexer troubleshooting
1. Check MAL connectivity (`SOURCE` env variable)
2. Verify MAL ID caches are accessible
3. Review indexer logs for errors
4. Use `--resume` flag to continue interrupted runs

### Performance optimization
1. Adjust microcaching settings
2. Tune `CACHE_*_EXPIRE` values
3. Monitor heartbeat health scores

## AI Assistant Context
When working with this project, remember:
- The project uses Laravel 13 with PHP 8.3+ (8.4 on Vercel)
- MongoDB is the primary database
- Search is via Typesense (when configured) or MongoDB $text, both as Scout engines
- Data is scraped from MyAnimeList via the Jikan parser
- Indexers have resume/fail support with configurable delays
- CORS is opt-in via `CORS_MIDDLEWARE` env variable
- No rate limiting in the app (limit at the gateway)
- A search engine outage is a 500 (there is no silent empty-result fallback)
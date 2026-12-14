# Jikan-to-Lighthouse Federation Migration Plan

## 1. Goal and boundaries

Make `apps/anime-federation` the public anime-catalog GraphQL subgraph. It should use the existing Jikan application,
the `jikan-me/jikan` crawler/parser, and the catalog's own models, repositories, mediator, and request handlers. It must
not proxy requests to `https://api.jikan.moe/v4`, and the Jikan application must not run as a Docker dependency.

The TypeScript `desu-api` remains responsible for MyAnimeList OAuth/account linking, a person's authenticated list,
and mutations to that list. Its anime references federate to the PHP catalog for public fields. The PHP subgraph does
not receive a user's cookie or authorization token.

The desired request path is:

```text
client -> gateway -> anime-federation (Laravel + Lighthouse)
                       -> existing Jikan request handlers / repositories
                       -> Jikan parser and scraper services
                       -> MongoDB/search/cache infrastructure
```

The existing Jikan REST routes may remain available during migration, but they are not the upstream data source for
GraphQL. Removing or changing those REST routes is a separate compatibility decision.

## 2. Preserve the existing Jikan implementation

Before changing its internals, inventory and retain the following application code:

- The Composer dependency `jikan-me/jikan` and its `Jikan\MyAnimeList\MalClient`, request DTOs, and response models.
- The application models, including [Anime.php](../app/Anime.php), and the parallel character, genre, person, and
  producer models.
- The request/handler path: `App\Dto\Anime*Command`, `App\Features\Anime*Handler`,
  `App\Contracts\Mediator`, and `App\Support\DefaultMediator`.
- The existing repository and scraping path, including `App\Repositories\DefaultAnimeRepository`,
  `App\Services\DefaultCachedScraperService`, the model's `scrape()` method, and the V4 controllers/resources.
- Existing configuration for MongoDB, the Jikan parser, caching, search indexing, and scheduled indexers.

Do not replace these with a new JSON mapper over Jikan's public REST response. The Jikan package's data and the
application's domain models are the source of truth for the new GraphQL fields.

## 3. Phase A — finish the Laravel 13 runtime migration

1. Keep the Laravel 13 framework and Lighthouse dependencies, and restore `jikan-me/jikan` plus the original
   application dependencies required by the retained source. Resolve dependency constraints deliberately; do not
   delete Jikan packages merely to make Composer resolve.
2. Resolve and commit a lockfile that includes the Jikan package and the Laravel-compatible MongoDB, Scout, HTTP,
   serialization, and search adapters the application actually uses. Where an old adapter only supports Lumen or an
   older Illuminate major, identify its replacement and test model/query compatibility before removing it.
3. Port the Lumen bootstrap responsibilities to Laravel 13:
   - Register Laravel-compatible application providers and preserve the bindings in `AppServiceProvider`.
   - Port event, console, exception, authentication, and middleware registration.
   - Recreate the service-container bindings for the Jikan HTTP client, `MalClient`, serializer, and scraper cache.
   - Port the REST route groups in `routes/web.v4.php`; preserve their existing response and cache behavior.
   - Replace Lumen-specific base classes and APIs in providers, controllers, middleware, models, and the console
     kernel. Search for every `Laravel\Lumen\` reference and either port it or document why it remains.
4. Preserve current environment keys and their meanings. Remove Lumen-only settings only after the replacement path is
   tested. Keep MongoDB, cache, search, scraper, and indexer configuration; the public Jikan HTTP base URL must not be
   introduced as the GraphQL catalog's upstream.
5. Add smoke tests for application boot, route registration, DI resolution of the parser and mediator, and one
   existing REST endpoint. Verify indexer/console commands separately from HTTP requests.

**Gate A:** `composer install --no-interaction`, Laravel boot, REST smoke tests, and existing relevant Jikan tests pass
without calling the public Jikan API.

## 4. Phase B — connect Lighthouse to existing application services

1. Keep Lighthouse's schema and federation integration in `graphql/` and expose the GraphQL route through
   Lighthouse's Laravel service provider. Confirm the schema is loaded by the application; do not implement a
   catch-all `/v4/{path}` proxy route.
2. Define GraphQL resolvers as thin adapters over existing application requests:
   - Top/search fields dispatch the existing anime search commands through `Mediator`.
   - Lookup and detail fields dispatch the matching lookup commands/handlers.
   - Nested fields use existing model relations, request handlers, or repositories, with batching where one GraphQL
     selection would otherwise trigger repeated scraper/database work.
   - Reuse the existing pagination/resource semantics where possible; translate them to the GraphQL connection shape
     at the boundary rather than rebuilding the catalog implementation.
3. Resolve entities from the existing repository/cache first. Preserve the Jikan app's intended scraper behavior for a
   cache miss, including request fingerprinting, cache TTLs, rate limits, and error mapping. Never silently turn
   parser, scraper, or upstream failures into empty successful results.
4. Add focused tests around the adapter boundary: fake the mediator/repository/parser, assert the correct existing
   request type is dispatched, and verify GraphQL output and error behavior. Unit tests must not scrape MyAnimeList or
   depend on an external network.

**Gate B:** A Lighthouse query reads catalog data through the existing Jikan application path, and a
`_entities` request resolves an anime using the same path.

## 5. Phase C — Federation and ID contract

Use the MyAnimeList numeric ID as the stable internal entity key, not as the public graph ID:

```graphql
type Anime @key(fields: "malId") {
  id: ID! @globalId
  malId: Int! @inaccessible
  aid: Int @deprecated(reason: "Use id")
}
```

- Map the model's `mal_id` to the internal `malId` key and to Lighthouse's `@globalId`-encoded public `id`. The
  encoded ID should be stable and type-qualified (for example, `Anime:1535` before Base64 encoding).
- Keep `malId` internal to federation. The `desu-api` and other subgraphs must use that same key when extending or
  referencing `Anime`; the TypeScript resolver must not decode a public global ID as if it were the MAL integer.
- Apply global-ID mapping to other numeric catalog identifiers only after confirming each field's entity type and
  compatibility needs. IDs for Anime, Character, Person, Genre, and Company must not collide across types.
- Decide the query argument transition before changing `anime(id: Int!)`: changing an existing argument to `ID!` is
  a breaking GraphQL contract. Prefer a staged deprecation/addition, update client operations and generated types,
  then remove the integer argument in a later breaking release. Keep `aid` only for a documented transition period.
- Update the course-federation `Anime` representation and every federation test/fixture at the same time as the key
  change. Recompose the complete supergraph; do not validate only the PHP SDL in isolation.

**Gate C:** Test the global ID encode/decode round trip, PHP entity resolution, TypeScript personal-list composition,
course entity references, inaccessible internal key, and the final composed client schema.

## 6. Phase D — split ownership and secure gateway routing

1. Move only public catalog ownership to `anime-federation`: search/top/lookups and public anime details/parts that
   the PHP Jikan application supports.
2. Keep account linking, personal list queries, list mutations, and user-specific `myListStatus` in `desu-api`.
   Those resolvers return an Anime representation containing the internal MAL key so the gateway can fetch public
   fields from PHP.
3. Configure the gateway's PHP subgraph as public credentials: forward only `accept-language` (and explicitly
   approved tracing headers if needed). Never forward `cookie`, `authorization`, user IDs, or arbitrary client
   headers to the scraper/catalog service.
4. Add an integration test that sends malicious identity/auth headers to the gateway and proves the PHP subgraph
   receives none of them, while the TypeScript subgraph still resolves personal fields under the user's session.
5. Remove TypeScript public catalog resolvers only after the gateway integration and client behavior pass. Keep the
   TypeScript personal-data resolvers and mutations in place.

**Gate D:** One gateway request can combine a PHP-owned anime field and a TypeScript-owned personal-list field, with
correct authorization and no credential leakage.

## 7. Phase E — local runtime and deployment

1. Remove Jikan REST/Mongo Docker services and their volumes only after confirming the app's own MongoDB/cache/search
   dependencies are represented correctly in local and deployed environments. The external crawler service itself
   must not be required as a container.
2. Run Laravel locally on the configured anime-subgraph port and point the gateway at that URL. Keep the gateway's
   SDL source directory and runtime URL in sync.
3. Treat synchronous GraphQL reads and background indexing/scraping as different workloads. Check Vercel's PHP runtime
   request limits, filesystem behavior, cold starts, and timeout limits. Use managed persistent MongoDB/cache/search
   services; run long indexer or scraper jobs on a scheduler/worker suited to long-running work rather than relying
   on a serverless request.
4. Validate Vercel deployment with a health/GraphQL smoke test and a real managed-data integration test. Do not mark
   serverless deployment ready based only on the presence of PHP runtime support.

## 8. Completion checklist

- [ ] Composer lock resolves Laravel 13, Lighthouse, and `jikan-me/jikan` together.
- [ ] The Laravel app boots with the existing Jikan providers, models, parser, mediator, cache, repositories, and routes.
- [ ] GraphQL resolvers dispatch existing Jikan application requests instead of calling Jikan REST externally.
- [ ] Federation composes with the `malId` internal key and public global IDs.
- [ ] Personal account/list ownership remains in TypeScript and works through the gateway.
- [ ] Gateway credential-isolation and end-to-end federation tests pass.
- [ ] No Jikan Docker service or GraphQL `api.jikan.moe` proxy remains.
- [ ] Local and Vercel runtime/dependency requirements are documented and smoke-tested.

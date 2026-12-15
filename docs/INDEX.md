# Index - Question to File Map

## Project Structure
- `app/` - Core application code
- `app/Console/Commands/Indexer/` - Indexer commands
- `app/Http/Controllers/V4DB/` - V4 API controllers
- `app/Models/` - Eloquent models (scraped documents; `CachedDocument` for sub-resources without a model)
- `app/Concerns/HasCrawlerSync.php` - the crawl-first read path (`resolveFresh`)
- `app/Services/Search/` - the Scout engines (Typesense, MongoDB `$text`)
- `app/GraphQL/` - Lighthouse resolvers, batch loaders, `@hydrate`
- `graphql/` - the GraphQL contract (federated subgraph)
- `app/Providers/` - Service providers
- `routes/` - Route definitions
- `config/` - Configuration files
- `database/` - Migrations and seed data
- `tests/` - Unit and integration tests

## Adding a New Endpoint or GraphQL Field
- `docs/RECIPE_ADD_ENDPOINT.md`
- Plan, decisions and status of the migration: `MIGRATION_PLAN.md`

## Search Configuration
- Typesense: `config/scout.php` typesense section
- Engines: `app/Services/Search/JikanTypesenseEngine.php`, `app/Services/Search/MongoTextEngine.php` (`SCOUT_DRIVER=typesense|mongo`)
- Model settings: `config/scout.php` model-settings section

## Caching
- Microcaching: `.env MICROCACHING` and `MICROCACHING_EXPIRE`
- Cache TTLs: `CACHE_DEFAULT_EXPIRE`, `CACHE_SEARCH_EXPIRE`, etc.
- Cache store: `CACHE_STORE` (legacy `CACHE_DRIVER`); Redis via `REDIS_URL` for locks and the negative cache

## Rate Limiting
- None in the app: limit at the gateway

## Heartbeat/Source Health
- `SOURCE` env variable: local | remote
- `SOURCE_BAD_HEALTH_THRESHOLD`: failover threshold
- `SOURCE_GOOD_HEALTH_SCORE`: disable failover score
- Stored in MongoDB (`failovers`, `failovers_meta`); good events debounced by `SOURCE_HEARTBEAT_INTERVAL`

## Indexer Commands
- `indexer:anime` - Index all anime
- `indexer:manga` - Index all manga
- `indexer:producers` - Index all producers
- `indexer:genres` - Index anime/manga genres
- `indexer:incremental` - Incremental indexing
- `indexer:harvest` - Phase A: Harvest character/people IDs
- `indexer:items` - Generic indexer for anime|manga|character|people
# anime-federation Agents Documentation

## Project Overview
A federated anime GraphQL service (Jikan catalog on Laravel 13 + Lighthouse) that provides API access to MyAnimeList data.

## Key Areas

### Architecture
- **Laravel 13** application with MongoDB ODM
- **nuwave/lighthouse** for GraphQL layer
- **Spatie Laravel Data** v4 for DTOs and mediator pattern
- **Laravel Scout** for search (Typesense or MongoDB $text)
- **Custom indexer commands** for data scraping and indexing

### Directory Structure
- `app/` - Core application code (models, DTOs, Features, Providers, Repositories, Services, Concerns)
- `app/Console/Commands/Indexer/` - Indexer commands (AnimeIndexer, HarvestIndexer, ItemsIndexer)
- `app/Http/Controllers/V4DB/` - V4 API controllers
- `app/Services/` - Service layer (Search services, CachedScraperService)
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
- When `SCOUT_DRIVER=typesense`: Typesense engine via `typesense-php` ^6.1
- When `SCOUT_DRIVER=null` (default): MongoDB $text search via `MongoSearchService`
- Graceful degradation: returns empty 200 when search engine is down
- Negative cache for missing IDs: `SCRAPE_MISS_TTL` = 60s default

### Caching
- Microcaching: configurable via `MICROCACHING` flag and `MICROCACHING_EXPIRE`
- Cache TTLs: `CACHE_DEFAULT_EXPIRE`, `CACHE_SEARCH_EXPIRE`, etc.
- Default driver: `array` (reset per Octane request in production)
- Can be overridden via `CACHE_DRIVER` env variable (file, redis, etc.)

### Rate Limiting
- Opt-in via `RATE_LIMIT_PER_MINUTE` env variable (default 0 = disabled)
- When enabled: limits requests per minute per client IP
- `TRUSTED_PROXIES` configures which proxies to trust for client IP detection

### Heartbeat/Source Health
- MyAnimeList heartbeat monitoring with failover support
- `SOURCE_BAD_HEALTH_THRESHOLD`: failover enabled after N bad requests
- `SOURCE_GOOD_HEALTH_SCORE`: disable failover if score exceeds threshold
- Heartbeat debounce: writes limited to 1 per second

### API Versions
- `/v1`, `/v2`, `/v3`: Discontinued versions (return 400)
- `/v4`: Current API version with full feature set
- Root `/`: System status and info

## Common Tasks

### Adding a new endpoint
1. Create DTO in `app/Dto/`
2. Create request handler in `app/Features/`
3. Add route in `routes/web.v4.php`
4. Add model/repository binding if needed
5. Update search configuration in `config/scout.php`
6. Add indexer command if data needs scraping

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
3. Configure `RATE_LIMIT_PER_MINUTE` if needed
4. Monitor heartbeat health scores

## AI Assistant Context
When working with this project, remember:
- The project uses Laravel 13 with PHP 8.3+
- MongoDB is the primary database
- Search is via Typesense (when configured) or MongoDB $text
- Data is scraped from MyAnimeList via the Jikan parser
- Indexers have resume/fail support with configurable delays
- CORS is opt-in via `CORS_MIDDLEWARE` env variable
- Rate limiting is opt-in via `RATE_LIMIT_PER_MINUTE`
- Search gracefully degrades to empty results when engine is down
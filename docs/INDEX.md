# Index - Question to File Map

## Project Structure
- `app/` - Core application code
- `app/Console/Commands/Indexer/` - Indexer commands
- `app/Http/Controllers/V4DB/` - V4 API controllers
- `app/Services/` - Service layer
- `app/Providers/` - Service providers
- `routes/` - Route definitions
- `config/` - Configuration files
- `database/` - Migrations and seed data
- `tests/` - Unit and integration tests

## Adding a New Endpoint
- DTO: `app/Dto/{Endpoint}Dto.php`
- Request Handler: `app/Features/{Endpoint}SearchHandler.php` or similar
- Route: `routes/web.v4.php`
- Search Config: `config/scout.php`
- Indexer: `app/Console/Commands/Indexer/{Endpoint}Indexer.php`

## Search Configuration
- Typesense: `config/scout.php` typesense section
- MongoDB fallback: `app/Services/MongoSearchService.php`
- Model settings: `config/scout.php` model-settings section

## Caching
- Microcaching: `.env MICROCACHING` and `MICROCACHING_EXPIRE`
- Cache TTLs: `CACHE_DEFAULT_EXPIRE`, `CACHE_SEARCH_EXPIRE`, etc.
- Cache driver: `CACHE_DRIVER` env variable

## Rate Limiting
- Opt-in: `RATE_LIMIT_PER_MINUTE` env variable (0 = disabled)
- Trusted proxies: `TRUSTED_PROXIES` config

## Heartbeat/Source Health
- `SOURCE` env variable: local | remote
- `SOURCE_BAD_HEALTH_THRESHOLD`: failover threshold
- `SOURCE_GOOD_HEALTH_SCORE`: disable failover score
- Debounce: 1 second interval

## Indexer Commands
- `indexer:anime` - Index all anime
- `indexer:manga` - Index all manga
- `indexer:producers` - Index all producers
- `indexer:genres` - Index anime/manga genres
- `indexer:incremental` - Incremental indexing
- `indexer:harvest` - Phase A: Harvest character/people IDs
- `indexer:items` - Generic indexer for anime|manga|character|people
# Recipe: Add a New API Endpoint

## Prerequisites
- Familiarity with Spatie Laravel Data DTOs
- Understanding of the mediator pattern
- Knowledge of Laravel Scout search configuration

## Step 1: Create the DTO
Create a Data Transfer Object in `app/Dto/`.

```php
<?php

namespace App\Dto;

use Spatie\LaravelData\DataClass;

class AnimeFullLookup extends DataClass
{
    public function __construct(
        public readonly ?int $mal_id,
        public readonly string $title,
        public readonly ?string $url,
        public readonly ?string $image_url,
        // ... other fields
    ) {}
}
```

## Step 2: Create the Request Handler
Create a feature/handler in `app/Features/`.

```php
<?php

namespace App\Features;

use App\Dto\AnimeFullLookup;
use App\Features\AnimeFullLookupHandler;
use App\Mixins\ScoutBuilderMixin;
use Spatie\LaravelData\DataResolver;

class AnimeFullLookupHandler
{
    public function handle(AnimeFullLookup $dto): mixed
    {
        // Use the repository to fetch data
        $anime = App\Anime::where('mal_id', $dto->mal_id)->first();

        // Or use the search service
        // $results = App\SearchService::search($dto->title);

        return $anime;
    }
}
```

Register the handler in `AppServiceProvider::registerRequestHandlers()`.

## Step 3: Add the Route
Add the route in `routes/web.v4.php`.

```php
Route::get('/anime/{id}/full', [SearchController::class, 'full'])->name('v4.anime.full');
```

## Step 4: Update Search Configuration
Add the model configuration in `config/scout.php` if search is needed.

```php
'App\Anime' => [
    'collection-schema' => [
        // field definitions
    ],
    'search-parameters' => [
        'query_by' => 'title,title_english,title_japanese',
        'sort_by' => '_text_match:desc',
    ],
],
```

## Step 5: Add Indexer (if needed)
Create an indexer command in `app/Console/Commands/Indexer/` if the endpoint data needs to be scraped from MAL.

```bash
php artisan make:command Indexer/AnimeFullLookupIndexer
```

## Step 6: Test the Endpoint
Run the relevant tests to verify the endpoint works correctly.

```bash
php artisan test --filter=AnimeFullLookup
```
# Recipe: add a REST endpoint or a GraphQL field

Data comes from MyAnimeList through the `jikan-me/jikan` client and is kept in MongoDB as Eloquent models. Two ways to
store a scraped thing, and both crawl only when the stored copy is missing or expired (`Cache::lock` singleflight, negative
cache for MAL 404s, stale copy when MAL is down):

| What | How | Example |
| --- | --- | --- |
| An entity with its own model (anime, manga, character, person, club, producer, user) | `HasCrawlerSync`: `Model::resolveFresh($id)`, `Model::resolveFreshMany($ids)` | `Anime::resolveFresh(21, requireDetail: true)` |
| A sub-resource without a model (pictures, episodes, news...) | `CachedDocument::resolve($collection, $key, $fetch)` under a canonical key built from what changes the scraped content | `CachedDocument::resolve('anime_pictures', 'anime:21:pictures', fn (MalClient $jikan) => ...)` |

Anime sub-resources that REST and GraphQL both read (characters, pictures, recommendations, episodes, episode) are defined
once in `App\Support\AnimeDocuments` (collection, key, fetch): add the next shared one there.

## REST (`/v4/...`)

1. **DTO** in `app/Dto/` (Spatie Laravel Data): the validated input. Lookups extend `LookupDataCommand`.
2. **Handler** in `app/Features/`:
   - one entity: extend `ItemLookupHandler`, set `protected string $model = Anime::class;`, implement `resource()`;
   - a sub-resource: extend `DocumentLookupHandler` and implement `document()`:

     ```php
     protected function document(Collection $requestParams): JikanApiModel
     {
         return AnimeDocuments::part('pictures', (int) $requestParams->get('id'));
     }
     ```

   - a search: Scout, whatever the driver (`SearchRequestHandler`):
     `Anime::search($q)->query(fn ($query) => $query->filter($params))->paginate($limit, 'page', $page)`;
   - a listing: a scope on the model (`Anime::query()->topAiring()->paginate(...)`), never a repository.
3. **Register** the handler in the handler list of `AppServiceProvider::registerRequestHandlers()` (the Mediator routes
   the DTO to it), and add the controller action and the route in `routes/web.v4.php`.
4. **Resource** in `app/Http/Resources/V4/`: it receives the model; `$this->field` / `$this['field']` read its attributes.
5. **Search fields**: a field `order_by` sorts by, or a filter Typesense should apply, must be declared in the model's
   `collection-schema` in `config/scout.php` and output by `toSearchableArray()`; changing it needs `scout:flush` + a re-import
   (`php artisan search:doctor` lists the collections that still need it).
6. **Tests**: fake MyAnimeList (`$this->app->instance('JikanParser', ...)`, see `tests/Concerns/UsesFakeMyAnimeList.php`),
   never the network. `tests/Integration/RouteSmokeCrawlTest` calls every registered `/v4` route; it must stay green.

## GraphQL (`graphql/<family>.graphql`: common, works, people, catalog, community)

1. **Schema first.** A field that is a stored attribute under another name needs no PHP:
   `titleEnglish: String @rename(attribute: "title_english")`. Lighthouse directives (`@rename`, `@globalId`, `@rules`,
   `@validator`, `@hydrate`) never reach the federation SDL. Cap list arguments: `first: Int = 10 @rules(apply: ["integer", "min:1", "max:100"])`
   (without `integer`, Laravel's `min`/`max` compare the string length).
2. **Logic** goes in `app/GraphQL/Types/<Type>/<Field>.php` (an invokable class; Lighthouse finds it by convention), roots in
   `app/GraphQL/Queries/<Field>.php`.
3. **No N+1**: read related documents through a batch loader (`BatchLoaderRegistry::instance($resolveInfo->path, ...)`,
   see `AnimePartLoader`). Fields of `Anime`/`Manga` are covered by `@hydrate`: a node built from a citation
   (`Anime::stub($attributes, $known)`) is loaded only when a field it doesn't know is selected. Declare new fields in
   `Anime::SUMMARY` when MyAnimeList's list pages carry them, or `BY_ID` when they need only the id.
4. **Errors**: throw `CatalogNotFoundException::notFound()` / `::retryable()`; the field answers `NOT_FOUND` with `retryable`.
5. **Check**: `pnpm nx run anime-federation:print-schema` (the SDL the gateway composes) and the GraphQL tests, with
   query counts where batching matters (`countMongoQueries` in `UsesFakeMyAnimeList`).

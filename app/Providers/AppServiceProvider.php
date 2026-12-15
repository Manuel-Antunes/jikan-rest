<?php

namespace App\Providers;

use App\Contracts\Mediator;
use App\Contracts\RequestHandler;
use App\Contracts\SearchAnalyticsService;
use App\Exceptions\Handler;
use App\Features;
use App\GraphQL\OneOfDirectiveLocator;
use App\GraphQL\OneOfTypeRegistry;
use App\GraphQL\Support\StrictGlobalId;
use App\Macros\CollectionOffsetGetFirst;
use App\Macros\ResponseJikanCacheFlags;
use App\Macros\To2dArrayWithDottedKeys;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Club;
use App\Models\GenreAnime;
use App\Models\GenreManga;
use App\Models\Magazine;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Producers;
use App\Models\Profile;
use App\Services\DefaultPrivateFieldMapperService;
use App\Services\DefaultSearchAnalyticsService;
use App\Services\DummySearchAnalyticsService;
use App\Services\PrivateFieldMapperService;
use App\Services\Search\JikanTypesenseEngine;
use App\Services\Search\MongoTextEngine;
use App\Support\CacheOptions;
use App\Support\DefaultMediator;
use App\Support\JikanConfig;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\ServiceProvider;
use Jikan\MyAnimeList\MalClient;
use Laravel\Scout\EngineManager;
use Nuwave\Lighthouse\GlobalId\GlobalId;
use Nuwave\Lighthouse\Schema\DirectiveLocator;
use Nuwave\Lighthouse\Schema\TypeRegistry;
use Sentry\State\Scope;
use Symfony\Component\HttpClient\HttpClient;
use Typesense\Client as Typesense;

class AppServiceProvider extends ServiceProvider
{
    /**
     * @throws \ReflectionException
     * @throws BindingResolutionException
     */
    public function boot(): void
    {
        $this->registerMacros();
        $this->registerSearchEngines();

        // Not shouldBeStrict(): preventAccessingMissingAttributes would break the schemaless Mongo documents (and the GraphQL hydration stubs), which legitimately lack fields.
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
        Model::preventLazyLoading(! $this->app->isProduction());

        if (config('jikan.reporting') && strtolower((string) config('jikan.reporting_driver')) === 'sentry') {
            \Sentry\configureScope(function (Scope $scope): void {
                $scope->setTag('rest.jikan.version', config('jikan.version'));
                $scope->setTag('parser.jikan.version', JIKAN_PARSER_VERSION);
            });
        }

        // the registration of request handlers should happen after the load of all service providers.
        $this->registerRequestHandlers();
    }

    /**
     * Register any application services.
     *
     * @throws \ReflectionException
     * @throws BindingResolutionException
     */
    public function register(): void
    {
        $this->app->singleton(JikanConfig::class, fn () => new JikanConfig(config('jikan')));
        $this->app->singleton(SearchAnalyticsService::class,
            ! $this->app->environment('testing') ? DefaultSearchAnalyticsService::class :
                DummySearchAnalyticsService::class);
        $this->app->alias(JikanConfig::class, 'jikan-config');
        // cache options class is used to share the request scope level cache settings
        $this->app->singleton(CacheOptions::class);
        $this->app->singleton(PrivateFieldMapperService::class, DefaultPrivateFieldMapperService::class);
        $this->registerJikanBindings();
        $this->app->bind(GlobalId::class, StrictGlobalId::class);
        // `@oneOf` inputs (see OneOfDirective)
        $this->app->singleton(TypeRegistry::class, OneOfTypeRegistry::class);
        $this->app->singleton(DirectiveLocator::class, OneOfDirectiveLocator::class);
        $this->app->singleton(ExceptionHandler::class, Handler::class);
    }

    /**
     * The Jikan HTTP client, parser and serializer bindings the Lumen bootstrap used to
     * create by hand. The parser and serializer are shared instances, as before.
     */
    private function registerJikanBindings(): void
    {
        $httpClient = HttpClient::create([
            'timeout' => config('jikan.source_timeout'),
        ]);
        $this->app->instance('HttpClient', $httpClient);
        $this->app->instance('JikanParser', new MalClient($httpClient));
        $this->app->instance('SerializerV4', SerializerFactory::createV4());
    }

    /**
     * `SCOUT_DRIVER=mongo` searches the model's collection with a MongoDB `$text` query; `typesense` is Scout's
     * Typesense engine with this API's relevance tuning.
     */
    private function registerSearchEngines(): void
    {
        $engines = $this->app->make(EngineManager::class);
        $engines->extend('mongo', fn () => new MongoTextEngine);
        $engines->extend('typesense', fn ($app) => new JikanTypesenseEngine(
            new Typesense(config('scout.typesense.client-settings')),
            config('scout.typesense.max_total_results', 1000),
            config('scout.typesense'),
            $app->make(JikanConfig::class),
            $app->make(SearchAnalyticsService::class),
        ));
    }

    private function registerRequestHandlers()
    {
        /*
         * This bit is about a "mediator" pattern for handling requests.
         */
        $this->app->bind(Mediator::class, DefaultMediator::class);
        /*
         * Contextual binding for the mediator.
         * Each request is represented as a data transfer object, and spatie/laravel-data package's service provider
         * registers them in the ioc container. For each request there is a request handler.
         * Validation for requests is specified in the DTOs.
         * Querying/Filtering entirely happens on the model side.
         * The lines below explicitly define the mapping between request handlers and model prototypes.
         * Every query starts from a fresh builder of the prototype ($model->newQuery()), so no query state is shared
         * between requests.
         */
        $this->app->when(DefaultMediator::class)
            ->needs(RequestHandler::class)
            ->give(function ($app) {
                $searchRequestHandlersDescriptors = [
                    Features\AnimeSearchHandler::class => new Anime,
                    Features\MangaSearchHandler::class => new Manga,
                    Features\CharacterSearchHandler::class => new Character,
                    Features\PeopleSearchHandler::class => new Person,
                    Features\ClubSearchHandler::class => new Club,
                    Features\MagazineSearchHandler::class => new Magazine,
                    Features\ProducerSearchHandler::class => new Producers,
                ];
                $requestHandlers = [];
                foreach ($searchRequestHandlersDescriptors as $handlerClass => $model) {
                    $requestHandlers[] = $app->make($handlerClass, ['model' => $model]);
                }

                // request handlers which only depend on a model prototype
                $requestHandlersWithOnlyModelDependency = [
                    Features\QueryRandomCharacterHandler::class => new Character,
                    Features\QueryRandomPersonHandler::class => new Person,
                    Features\QueryRandomUserHandler::class => new Profile,
                    Features\AnimeGenreListHandler::class => new GenreAnime,
                    Features\MangaGenreListHandler::class => new GenreManga,
                ];

                foreach ($requestHandlersWithOnlyModelDependency as $handlerClass => $model) {
                    $requestHandlers[] = $app->make($handlerClass, ['model' => $model]);
                }

                // handlers whose dependencies the container resolves (the stored MyAnimeList documents are read through the models)
                $requestHandlersWithNoDependencies = [
                    // top queries don't use the search engine
                    Features\QueryTopAnimeItemsHandler::class,
                    Features\QueryTopMangaItemsHandler::class,
                    Features\QueryTopCharactersHandler::class,
                    Features\QueryTopPeopleHandler::class,
                    Features\QueryRandomAnimeHandler::class,
                    Features\QueryRandomMangaHandler::class,
                    Features\QueryAnimeSchedulesHandler::class,
                    Features\QueryCurrentAnimeSeasonHandler::class,
                    Features\QuerySpecificAnimeSeasonHandler::class,
                    Features\QueryUpcomingAnimeSeasonHandler::class,
                    Features\AnimeFullLookupHandler::class,
                    Features\AnimeLookupHandler::class,
                    Features\UserSearchHandler::class,
                    Features\QueryTopReviewsHandler::class,
                    Features\UserByIdLookupHandler::class,
                    Features\AnimeCharactersLookupHandler::class,
                    Features\AnimeStaffLookupHandler::class,
                    Features\AnimeEpisodesLookupHandler::class,
                    Features\AnimeEpisodeLookupHandler::class,
                    Features\AnimeNewsLookupHandler::class,
                    Features\AnimeForumLookupHandler::class,
                    Features\AnimeVideosLookupHandler::class,
                    Features\AnimeVideosEpisodesLookupHandler::class,
                    Features\AnimePicturesLookupHandler::class,
                    Features\AnimeStatsLookupHandler::class,
                    Features\AnimeMoreInfoLookupHandler::class,
                    Features\AnimeRecommendationsLookupHandler::class,
                    Features\AnimeReviewsLookupHandler::class,
                    Features\AnimeRelationsLookupHandler::class,
                    Features\AnimeExternalLookupHandler::class,
                    Features\AnimeStreamingLookupHandler::class,
                    Features\AnimeThemesLookupHandler::class,
                    Features\AnimeUserUpdatesLookupHandler::class,
                    Features\CharacterLookupHandler::class,
                    Features\CharacterFullLookupHandler::class,
                    Features\CharacterAnimeLookupHandler::class,
                    Features\CharacterMangaLookupHandler::class,
                    Features\CharacterVoicesLookupHandler::class,
                    Features\CharacterPicturesLookupHandler::class,
                    Features\ClubLookupHandler::class,
                    Features\ClubMembersLookupHandler::class,
                    Features\ClubStaffLookupHandler::class,
                    Features\ClubRelationsLookupHandler::class,
                    Features\MangaCharactersLookupHandler::class,
                    Features\MangaNewsLookupHandler::class,
                    Features\MangaForumLookupHandler::class,
                    Features\MangaPicturesLookupHandler::class,
                    Features\MangaStatsLookupHandler::class,
                    Features\MangaMoreInfoLookupHandler::class,
                    Features\MangaRecommendationsLookupHandler::class,
                    Features\MangaUserUpdatesLookupHandler::class,
                    Features\MangaReviewsLookupHandler::class,
                    Features\MangaLookupHandler::class,
                    Features\MangaFullLookupHandler::class,
                    Features\MangaRelationsLookupHandler::class,
                    Features\MangaExternalLookupHandler::class,
                    Features\PersonLookupHandler::class,
                    Features\PersonAnimeLookupHandler::class,
                    Features\PersonFullLookupHandler::class,
                    Features\PersonMangaLookupHandler::class,
                    Features\PersonVoicesLookupHandler::class,
                    Features\PersonPicturesLookupHandler::class,
                    Features\ProducerLookupHandler::class,
                    Features\ProducerFullLookupHandler::class,
                    Features\ProducerExternalLookupHandler::class,
                    Features\QueryAnimeRecommendationsHandler::class,
                    Features\QueryMangaRecommendationsHandler::class,
                    Features\QueryAnimeReviewsHandler::class,
                    Features\QueryMangaReviewsHandler::class,
                    Features\QueryAnimeSeasonListHandler::class,
                    Features\UserFullLookupHandler::class,
                    Features\UserProfileLookupHandler::class,
                    Features\UserStatisticsLookupHandler::class,
                    Features\UserFavoritesLookupHandler::class,
                    Features\UserUpdatesLookupHandler::class,
                    Features\UserAboutLookupHandler::class,
                    Features\UserHistoryLookupHandler::class,
                    Features\UserFriendsLookupHandler::class,
                    Features\UserReviewsLookupHandler::class,
                    Features\UserRecommendationsLookupHandler::class,
                    Features\UserClubsLookupHandler::class,
                    Features\UserExternalLookupHandler::class,
                    Features\QueryRecentlyOnlineUsersHandler::class,
                    Features\QueryRecentlyAddedEpisodesHandler::class,
                    Features\QueryPopularEpisodesHandler::class,
                    Features\QueryRecentlyAddedPromoVideosHandler::class,
                    Features\QueryPopularPromoVideosHandler::class,
                    Features\QueryAnimeListOfUserHandler::class,
                    Features\QueryMangaListOfUserHandler::class,
                ];

                foreach ($requestHandlersWithNoDependencies as $handlerClass) {
                    $requestHandlers[] = $this->app->make($handlerClass);
                }

                return $requestHandlers;
            });
    }

    /**
     * @throws \ReflectionException
     * @throws BindingResolutionException
     */
    private function registerMacros(): void
    {
        Collection::make($this->collectionMacros())
            ->reject(fn ($class, $macro) => Collection::hasMacro($macro))
            ->each(fn ($class, $macro) => Collection::macro($macro, app($class)()));

        Response::macro('addJikanCacheFlags', app(ResponseJikanCacheFlags::class)());
        JsonResponse::macro('addJikanCacheFlags', app(ResponseJikanCacheFlags::class)());
    }

    private function collectionMacros(): array
    {
        return [
            'to2dArrayWithDottedKeys' => To2dArrayWithDottedKeys::class,
            'offsetGetFirst' => CollectionOffsetGetFirst::class,
        ];
    }
}

<?php

return [
    'max_results_per_page' => env('MAX_RESULTS_PER_PAGE', 25),
    'micro_caching_enabled' => env('MICROCACHING', false),
    'default_cache_expire' => env('CACHE_DEFAULT_EXPIRE', 86400),
    // seconds a stored page of the MyAnimeList top or search (`catalog_feeds`) is served before it is crawled again
    'feed_ttl' => (int) env('CACHE_FEED_EXPIRE', 3600),
    // seconds a MyAnimeList 404 is remembered, so a missing anime is not scraped again on every request
    'scrape_miss_ttl' => env('SCRAPE_MISS_TTL', 60),
    'version' => env('APP_VERSION'),
    'disable_user_lists' => (bool) env('DISABLE_USER_LISTS', false),
    'reporting' => env('REPORTING', false),
    'reporting_driver' => env('REPORTING_DRIVER'),
    'caching' => env('CACHING'),
    'micro_caching_expire' => env('MICROCACHING_EXPIRE', 60),
    'queue_delay_per_job' => env('QUEUE_DELAY_PER_JOB', 5),
    'source_timeout' => env('SOURCE_TIMEOUT', 1),
    'source_bad_health_range' => env('SOURCE_BAD_HEALTH_RANGE'),
    'source_bad_health_max_store' => env('SOURCE_BAD_HEALTH_MAX_STORE'),
    'source_bad_health_recheck' => env('SOURCE_BAD_HEALTH_RECHECK'),
    'source_good_health_score' => env('SOURCE_GOOD_HEALTH_SCORE'),
    // events needed in the window before the health score may enable the failover
    'source_bad_health_threshold' => (int) env('SOURCE_BAD_HEALTH_THRESHOLD', 10),
    // seconds between two good heartbeat events written to MongoDB (per PHP process)
    'source_heartbeat_interval' => (float) env('SOURCE_HEARTBEAT_INTERVAL', 1.0),
    'github_reporting' => env('GITHUB_REPORTING', true),
    'github_rest' => env('GITHUB_REST', 'jikan-me/jikan-rest'),
    'github_api' => env('GITHUB_API', 'jikan-me/jikan'),
    // CACHE_<TYPE>_EXPIRE per request type (the first url segment); falls back to default_cache_expire
    'cache_expire_by_type' => collect([
        'anime', 'manga', 'characters', 'people', 'seasons', 'producers', 'magazines', 'users', 'genres', 'top',
        'clubs', 'reviews', 'recommendations', 'watch', 'random', 'search', 'meta', 'user', 'userlist',
        '404', 'microcache',
    ])->mapWithKeys(fn (string $type) => [$type => env('CACHE_'.strtoupper($type).'_EXPIRE')])->all(),
    'typesense_options' => [
        'text_match_buckets' => env('TYPESENSE_TEXT_MATCH_BUCKETS', 1),
        'typo_tokens_threshold' => env('TYPESENSE_TYPO_TOKENS_THRESHOLD'),
        'drop_tokens_threshold' => env('TYPESENSE_DROP_TOKENS_THRESHOLD'),
        'search_cutoff_ms' => env('TYPESENSE_SEARCH_CUTOFF_MS', 450),
        'exhaustive_search' => env('TYPESENSE_ENABLE_EXHAUSTIVE_SEARCH', 'false'),
    ],
    'per_endpoint_cache_ttl' => [
        /**
         * Anime
         */
        'AnimeController@main' => env('CACHE_DEFAULT_EXPIRE'),
        'AnimeController@characters_staff' => env('CACHE_DEFAULT_EXPIRE'),
        'AnimeController@characters' => env('CACHE_DEFAULT_EXPIRE'),
        'AnimeController@staff' => env('CACHE_DEFAULT_EXPIRE'),
        'AnimeController@episodes' => env('CACHE_DEFAULT_EXPIRE'),
        'AnimeController@episode' => env('CACHE_DEFAULT_EXPIRE'),
        'AnimeController@news' => env('CACHE_DEFAULT_EXPIRE'),
        'AnimeController@forum' => env('CACHE_DEFAULT_EXPIRE'),
        'AnimeController@videos' => env('CACHE_DEFAULT_EXPIRE'),
        'AnimeController@videosEpisodes' => env('CACHE_DEFAULT_EXPIRE'),
        'AnimeController@pictures' => env('CACHE_DEFAULT_EXPIRE'),
        'AnimeController@stats' => env('CACHE_DEFAULT_EXPIRE'),
        'AnimeController@moreInfo' => env('CACHE_DEFAULT_EXPIRE'),
        'AnimeController@recommendations' => env('CACHE_DEFAULT_EXPIRE'),
        'AnimeController@userupdates' => env('CACHE_DEFAULT_EXPIRE'),
        'AnimeController@reviews' => env('CACHE_DEFAULT_EXPIRE'),

        /**
         * Manga
         */
        'MangaController@main' => env('CACHE_DEFAULT_EXPIRE'),
        'MangaController@characters' => env('CACHE_DEFAULT_EXPIRE'),
        'MangaController@news' => env('CACHE_DEFAULT_EXPIRE'),
        'MangaController@forum' => env('CACHE_DEFAULT_EXPIRE'),
        'MangaController@pictures' => env('CACHE_DEFAULT_EXPIRE'),
        'MangaController@stats' => env('CACHE_DEFAULT_EXPIRE'),
        'MangaController@moreInfo' => env('CACHE_DEFAULT_EXPIRE'),
        'MangaController@recommendations' => env('CACHE_DEFAULT_EXPIRE'),
        'MangaController@userupdates' => env('CACHE_DEFAULT_EXPIRE'),
        'MangaController@reviews' => env('CACHE_DEFAULT_EXPIRE'),

        /**
         * Characters
         */
        'CharacterController@main' => env('CACHE_DEFAULT_EXPIRE'),
        'CharacterController@anime' => env('CACHE_DEFAULT_EXPIRE'),
        'CharacterController@manga' => env('CACHE_DEFAULT_EXPIRE'),
        'CharacterController@voices' => env('CACHE_DEFAULT_EXPIRE'),
        'CharacterController@pictures' => env('CACHE_DEFAULT_EXPIRE'),

        /**
         * Person
         */
        'PersonController@main' => env('CACHE_DEFAULT_EXPIRE'),
        'PersonController@anime' => env('CACHE_DEFAULT_EXPIRE'),
        'PersonController@manga' => env('CACHE_DEFAULT_EXPIRE'),
        'PersonController@seiyuu' => env('CACHE_DEFAULT_EXPIRE'),
        'PersonController@pictures' => env('CACHE_DEFAULT_EXPIRE'),

        /**
         * Season
         */
        'SeasonController@archive' => env('CACHE_DEFAULT_EXPIRE'),
        'SeasonController@later' => env('CACHE_DEFAULT_EXPIRE'),
        'SeasonController@main' => env('CACHE_DEFAULT_EXPIRE'),

        /**
         * Schedule
         */
        'ScheduleController@main' => env('CACHE_DEFAULT_EXPIRE'),

        /**
         * Producers
         */
        'ProducerController@main' => env('CACHE_DEFAULT_EXPIRE'),

        /**
         * Magazines
         */
        'MagazineController@main' => env('CACHE_MAGAZINE_EXPIRE'),
        'MagazineController@resource' => env('CACHE_DEFAULT_EXPIRE'),

        /**
         * Users
         */
        'UserController@recentlyOnline' => env('CACHE_DEFAULT_EXPIRE'),
        'UserController@profile' => env('CACHE_USER_EXPIRE'),
        'UserController@statistics' => env('CACHE_USER_EXPIRE'),
        'UserController@favorites' => env('CACHE_USER_EXPIRE'),
        'UserController@about' => env('CACHE_USER_EXPIRE'),
        'UserController@history' => env('CACHE_USER_EXPIRE'),
        'UserController@friends' => env('CACHE_USER_EXPIRE'),
        'UserController@recommendations' => env('CACHE_USER_EXPIRE'),
        'UserController@reviews' => env('CACHE_USER_EXPIRE'),
        'UserController@clubs' => env('CACHE_USER_EXPIRE'),

        /**
         * User Lists
         */
        'UserController@animelist' => env('CACHE_USERLIST_EXPIRE'),
        'UserController@mangalist' => env('CACHE_USERLIST_EXPIRE'),

        /**
         * Genre
         */
        'GenreController@mainAnime' => env('CACHE_GENRE_EXPIRE'),
        'GenreController@mainManga' => env('CACHE_GENRE_EXPIRE'),
        'GenreController@anime' => env('CACHE_DEFAULT_EXPIRE'),
        'GenreController@manga' => env('CACHE_DEFAULT_EXPIRE'),

        /**
         * Top
         */
        'TopController@anime' => env('CACHE_DEFAULT_EXPIRE'),
        'TopController@manga' => env('CACHE_DEFAULT_EXPIRE'),
        'TopController@characters' => env('CACHE_DEFAULT_EXPIRE'),
        'TopController@people' => env('CACHE_DEFAULT_EXPIRE'),
        'TopController@reviews' => env('CACHE_DEFAULT_EXPIRE'),

        /**
         * Search
         */
        'SearchController@anime' => env('CACHE_SEARCH_EXPIRE'),
        'SearchController@manga' => env('CACHE_SEARCH_EXPIRE'),
        'SearchController@character' => env('CACHE_SEARCH_EXPIRE'),
        'SearchController@people' => env('CACHE_SEARCH_EXPIRE'),
        'SearchController@users' => env('CACHE_SEARCH_EXPIRE'),
        'SearchController@userById' => env('CACHE_SEARCH_EXPIRE'),
        'SearchController@producers' => env('CACHE_SEARCH_EXPIRE'),

        'ClubController@main' => env('CACHE_DEFAULT_EXPIRE'),
        'ClubController@members' => env('CACHE_DEFAULT_EXPIRE'),

        'ReviewsController@anime' => env('CACHE_DEFAULT_EXPIRE'),
        'ReviewsController@manga' => env('CACHE_DEFAULT_EXPIRE'),

        'RecommendationsController@anime' => env('CACHE_DEFAULT_EXPIRE'),
        'RecommendationsController@manga' => env('CACHE_DEFAULT_EXPIRE'),

        'WatchController@recentEpisodes' => env('CACHE_DEFAULT_EXPIRE'),
        'WatchController@popularEpisodes' => env('CACHE_DEFAULT_EXPIRE'),
        'WatchController@recentPromos' => env('CACHE_DEFAULT_EXPIRE'),
        'WatchController@popularPromos' => env('CACHE_DEFAULT_EXPIRE'),
    ],
];

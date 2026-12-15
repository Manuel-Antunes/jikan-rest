<?php

// The numeric fields the REST `order_by` can sort a search by. `.*` (auto) alone does not make them sortable, and
// declares nothing at all while the collection is empty, which fails the search with "no sortable field".
$sortable = fn (array $fields) => array_map(
    fn (string $type, string $name) => ['name' => $name, 'type' => $type, 'optional' => $name !== 'mal_id', 'sort' => true],
    array_values($fields),
    array_keys($fields),
);

// The fields the REST filters evaluate in Typesense (`filterable` below): declared too, because an empty collection
// declares nothing through `.*`, and a filter on an unknown field fails the search.
$filterable = fn (array $fields) => array_map(
    fn (string $type, string $name) => ['name' => $name, 'type' => $type, 'optional' => true],
    array_values($fields),
    array_keys($fields),
);

return [

    /*
    |--------------------------------------------------------------------------
    | Default Search Engine
    |--------------------------------------------------------------------------
    |
    | This option controls the default search connection that gets used while
    | using Laravel Scout. This connection is used when syncing all models
    | to the search service. You should adjust this based on your needs.
    |
    | Supported: "mongo" (MongoDB `$text` search in the models' own collections, the default) and "typesense".
    | The legacy "null"/"none" values mean "mongo".
    |
    */

    'driver' => match (env('SCOUT_DRIVER')) {
        null, '', 'none' => 'mongo',
        default => env('SCOUT_DRIVER'),
    },

    /*
    |--------------------------------------------------------------------------
    | Index Prefix
    |--------------------------------------------------------------------------
    |
    | Here you may specify a prefix that will be applied to all search index
    | names used by Scout. This prefix may be useful if you have multiple
    | "tenants" or applications sharing the same search infrastructure.
    |
    */

    'prefix' => env('SCOUT_PREFIX', ''),

    /*
    |--------------------------------------------------------------------------
    | Queue Data Syncing
    |--------------------------------------------------------------------------
    |
    | This option allows you to control if the operations that sync your data
    | with your search engines are queued. When this is set to "true" then
    | all automatic data syncing will get queued for better performance.
    |
    */

    'queue' => env('SCOUT_QUEUE', false),

    /*
    |--------------------------------------------------------------------------
    | Database Transactions
    |--------------------------------------------------------------------------
    |
    | This configuration option determines if your data will only be synced
    | with your search indexes after every open database transaction has
    | been committed, thus preventing any discarded data from syncing.
    |
    */

    'after_commit' => false,

    /*
    |--------------------------------------------------------------------------
    | Chunk Sizes
    |--------------------------------------------------------------------------
    |
    | These options allow you to control the maximum chunk size when you are
    | mass importing data into the search engine. This allows you to fine
    | tune each of these chunk sizes based on the power of the servers.
    |
    */

    'chunk' => [
        'searchable' => 500,
        'unsearchable' => 500,
    ],

    /*
    |--------------------------------------------------------------------------
    | Soft Deletes
    |--------------------------------------------------------------------------
    |
    | This option allows to control whether to keep soft deleted records in
    | the search indexes. Maintaining soft deleted records can be useful
    | if your application still needs to search for the records later.
    |
    */

    'soft_delete' => false,

    /*
    |--------------------------------------------------------------------------
    | Identify User
    |--------------------------------------------------------------------------
    |
    | This option allows you to control whether to notify the search engine
    | of the user performing the search. This is sometimes useful if the
    | engine supports any analytics based on this application's users.
    |
    | Supported engines: "algolia"
    |
    */

    'identify' => env('SCOUT_IDENTIFY', false),

    /*
    |--------------------------------------------------------------------------
    | Algolia Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your Algolia settings. Algolia is a cloud hosted
    | search engine which works great with Scout out of the box. Just plug
    | in your application ID and admin API key to get started searching.
    |
    */

    'algolia' => [
        'id' => env('ALGOLIA_APP_ID', ''),
        'secret' => env('ALGOLIA_SECRET', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | TypeSense Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your TypeSense settings. TypeSense is an open
    | source search engine. Below, you can state
    | the host and key information for your own TypeSense installation.
    |
    | See: https://typesense.org/docs/
    |
    */

    'typesense' => [
        'client-settings' => [
            'api_key' => env('TYPESENSE_API_KEY', 'abcd'),
            'nodes' => [
                [
                    'host' => env('TYPESENSE_HOST', 'localhost'),
                    'port' => env('TYPESENSE_PORT', '8108'),
                    'path' => env('TYPESENSE_PATH', ''),
                    'protocol' => env('TYPESENSE_PROTOCOL', 'http'),
                ],
            ],
            'nearest_node' => [
                'host' => env('TYPESENSE_HOST', 'localhost'),
                'port' => env('TYPESENSE_PORT', '8108'),
                'path' => env('TYPESENSE_PATH', ''),
                'protocol' => env('TYPESENSE_PROTOCOL', 'http'),
            ],
            'connection_timeout_seconds' => 2,
            'healthcheck_interval_seconds' => 30,
            'num_retries' => 3,
            'retry_interval_seconds' => 1,
        ],
        'max_total_results' => 1000,
        'import_action' => 'upsert',
        'model-settings' => [
            'App\\Models\\Anime' => [
                'collection-schema' => [
                    'fields' => [
                        ...$sortable(['mal_id' => 'int32', 'start_date' => 'int64', 'end_date' => 'int64', 'episodes' => 'int32', 'score' => 'float', 'scored_by' => 'int32', 'rank' => 'int32', 'popularity' => 'int32', 'members' => 'int64', 'favorites' => 'int64']),
                        ...$filterable(['approved' => 'bool', 'airing' => 'bool', 'type' => 'string', 'status' => 'string', 'rating' => 'string']),
                        [
                            'name' => '.*',
                            'type' => 'auto',
                        ],
                        [
                            'name' => 'title',
                            'type' => 'string',
                            'optional' => false,
                            'infix' => true,
                            'sort' => true,
                        ],
                        [
                            'name' => 'title_transformed',
                            'type' => 'string',
                            'optional' => false,
                            'infix' => true,
                            'sort' => true,
                        ],
                        [
                            'name' => 'title_japanese',
                            'type' => 'string',
                            'optional' => true,
                            'locale' => 'jp',
                            'infix' => true,
                            'sort' => false,
                        ],
                        [
                            'name' => 'title_japanese_transformed',
                            'type' => 'string',
                            'optional' => true,
                            'locale' => 'jp',
                            'infix' => true,
                            'sort' => false,
                        ],
                        [
                            'name' => 'title_english',
                            'type' => 'string',
                            'optional' => true,
                            'infix' => true,
                            'sort' => true,
                        ],
                        [
                            'name' => 'title_english_transformed',
                            'type' => 'string',
                            'optional' => true,
                            'infix' => true,
                            'sort' => true,
                        ],
                        [
                            'name' => 'title_synonyms',
                            'type' => 'string[]',
                            'optional' => true,
                            'infix' => true,
                            'sort' => false,
                        ],
                    ],
                ],
                // the REST filters Typesense can evaluate itself (see JikanTypesenseEngine)
                'filterable' => ['approved', 'airing', 'type', 'status', 'rating', 'score'],
                'search-parameters' => [
                    'query_by' => 'title,title_transformed,title_english,title_english_transformed,title_japanese,title_japanese_transformed,title_synonyms',
                    'query_by_weights' => '2,2,1,1,3,3,1',
                    // Typesense takes three sort fields: mal_id (a fixed order for equal hits, so pages neither repeat
                    // nor skip one) took the place of rank, which follows popularity closely
                    'sort_by' => '_text_match(buckets:1):desc,popularity:asc,mal_id:asc',
                    'title_attribute' => 'title',
                ],
            ],
            'App\\Models\\Character' => [
                'collection-schema' => [
                    'fields' => [
                        ...$sortable(['mal_id' => 'int32', 'member_favorites' => 'int64']),
                        [
                            'name' => '.*',
                            'type' => 'auto',
                        ],
                        [
                            'name' => 'name',
                            'type' => 'string',
                            'sort' => true,
                            'optional' => false,
                        ],
                    ],
                ],
                'search-parameters' => [
                    'query_by' => 'name,name_kanji',
                    'sort_by' => '_text_match(buckets:1):desc,member_favorites:desc,mal_id:asc',
                    'title_attribute' => 'name',
                ],
            ],
            'App\\Models\\Club' => [
                'collection-schema' => [
                    'fields' => [
                        ...$sortable(['mal_id' => 'int32', 'members' => 'int64', 'created' => 'int64']),
                        [
                            'name' => '.*',
                            'type' => 'auto',
                        ],
                        [
                            'name' => 'name',
                            'type' => 'string',
                            'sort' => true,
                            'optional' => false,
                        ],
                    ],
                ],
                'search-parameters' => [
                    'query_by' => 'name',
                    'sort_by' => '_text_match(buckets:1):desc,members:desc,mal_id:asc',
                    'title_attribute' => 'name',
                ],
            ],
            'App\\Models\\GenreAnime' => [
                'collection-schema' => [
                    'fields' => [
                        [
                            'name' => '.*',
                            'type' => 'auto',
                        ],
                        [
                            'name' => 'name',
                            'type' => 'string',
                            'sort' => true,
                            'optional' => false,
                        ],
                    ],
                ],
                'search-parameters' => [
                    'query_by' => 'name',
                    'title_attribute' => 'name',
                ],
            ],
            'App\\Models\\GenreManga' => [
                'collection-schema' => [
                    'fields' => [
                        [
                            'name' => '.*',
                            'type' => 'auto',
                        ],
                        [
                            'name' => 'name',
                            'type' => 'string',
                            'sort' => true,
                            'optional' => false,
                        ],
                    ],
                ],
                'search-parameters' => [
                    'query_by' => 'name',
                    'title_attribute' => 'name',
                ],
            ],
            'App\\Models\\Magazine' => [
                'collection-schema' => [
                    'fields' => [
                        ...$sortable(['mal_id' => 'int32', 'count' => 'int32']),
                        [
                            'name' => '.*',
                            'type' => 'auto',
                        ],
                        [
                            'name' => 'name',
                            'type' => 'string',
                            'sort' => true,
                            'optional' => false,
                        ],
                    ],
                ],
                'search-parameters' => [
                    'query_by' => 'name',
                    'sort_by' => '_text_match(buckets:1):desc,count:desc,mal_id:asc',
                    'title_attribute' => 'name',
                ],
            ],
            'App\\Models\\Manga' => [
                'collection-schema' => [
                    'fields' => [
                        ...$sortable(['mal_id' => 'int32', 'start_date' => 'int64', 'end_date' => 'int64', 'chapters' => 'int32', 'volumes' => 'int32', 'score' => 'float', 'scored_by' => 'int32', 'rank' => 'int32', 'popularity' => 'int32', 'members' => 'int64', 'favorites' => 'int64']),
                        ...$filterable(['approved' => 'bool', 'publishing' => 'bool', 'type' => 'string', 'status' => 'string']),
                        [
                            'name' => '.*',
                            'type' => 'auto',
                        ],
                        [
                            'name' => 'title',
                            'type' => 'string',
                            'optional' => false,
                            'infix' => true,
                            'sort' => true,
                        ],
                        [
                            'name' => 'title_transformed',
                            'type' => 'string',
                            'optional' => false,
                            'infix' => true,
                            'sort' => true,
                        ],
                        [
                            'name' => 'title_japanese',
                            'type' => 'string',
                            'optional' => true,
                            'locale' => 'jp',
                            'infix' => true,
                            'sort' => false,
                        ],
                        [
                            'name' => 'title_japanese_transformed',
                            'type' => 'string',
                            'optional' => true,
                            'locale' => 'jp',
                            'infix' => true,
                            'sort' => false,
                        ],
                        [
                            'name' => 'title_english',
                            'type' => 'string',
                            'optional' => true,
                            'infix' => true,
                            'sort' => true,
                        ],
                        [
                            'name' => 'title_english_transformed',
                            'type' => 'string',
                            'optional' => true,
                            'infix' => true,
                            'sort' => true,
                        ],
                        [
                            'name' => 'title_synonyms',
                            'type' => 'string[]',
                            'optional' => true,
                            'infix' => true,
                            'sort' => false,
                        ],
                    ],
                ],
                // the REST filters Typesense can evaluate itself (see JikanTypesenseEngine)
                'filterable' => ['approved', 'publishing', 'type', 'status', 'score'],
                'search-parameters' => [
                    'query_by' => 'title,title_transformed,title_english,title_english_transformed,title_japanese,title_japanese_transformed,title_synonyms',
                    'query_by_weights' => '2,2,1,1,3,3,1',
                    // Typesense takes three sort fields: mal_id (a fixed order for equal hits, so pages neither repeat
                    // nor skip one) took the place of rank, which follows popularity closely
                    'sort_by' => '_text_match(buckets:1):desc,popularity:asc,mal_id:asc',
                    'title_attribute' => 'title',
                ],
            ],
            'App\\Models\\Person' => [
                'collection-schema' => [
                    'fields' => [
                        ...$sortable(['mal_id' => 'int32', 'birthday' => 'int64', 'member_favorites' => 'int64']),
                        [
                            'name' => '.*',
                            'type' => 'auto',
                        ],
                        [
                            'name' => 'name',
                            'type' => 'string',
                            'sort' => true,
                            'optional' => false,
                        ],
                    ],
                ],
                'search-parameters' => [
                    'query_by' => 'name,given_name,family_name,alternate_names',
                    'sort_by' => '_text_match(buckets:1):desc,member_favorites:desc,mal_id:asc',
                    'title_attribute' => 'name',
                ],
            ],
            'App\\Models\\Producers' => [
                'collection-schema' => [
                    'fields' => [
                        ...$sortable(['mal_id' => 'int32', 'count' => 'int32', 'favorites' => 'int64', 'established' => 'int64']),
                        [
                            'name' => '.*',
                            'type' => 'auto',
                        ],
                        [
                            'name' => 'titles',
                            'type' => 'string',
                            'optional' => false,
                            'infix' => true,
                            'sort' => true,
                        ],
                        [
                            'name' => 'url',
                            'type' => 'string',
                            'optional' => false,
                            'infix' => true,
                            'sort' => true,
                        ],
                    ],
                ],
                'search-parameters' => [
                    'query_by' => 'url,titles',
                    'sort_by' => '_text_match(buckets:1):desc,favorites:desc,mal_id:asc',
                    'title_attribute' => 'titles',
                ],
            ],
            'App\\Models\\Profile' => [
                'collection-schema' => [
                    'fields' => [
                        [
                            'name' => '.*',
                            'type' => 'auto',
                        ],
                        [
                            'name' => 'username',
                            'type' => 'string',
                            'sort' => true,
                            'optional' => false,
                        ],
                    ],
                ],
                'search-parameters' => [
                    'query_by' => 'username',
                    'title_attribute' => 'username',
                ],
            ],
            'App\\Models\\SearchMetric' => [
                'collection-schema' => [
                    'fields' => [
                        [
                            'name' => 'id',
                            'type' => 'string',
                            'optional' => false,
                        ],
                        [
                            'name' => 'search_term',
                            'type' => 'string',
                            'optional' => false,
                            'sort' => false,
                            'infix' => true,
                        ],
                        [
                            'name' => 'request_count',
                            'type' => 'int64',
                            'sort' => true,
                            'optional' => false,
                        ],
                        [
                            'name' => 'hits',
                            'type' => 'int64[]',
                            'sort' => false,
                            'optional' => false,
                        ],
                        [
                            'name' => 'hits_count',
                            'type' => 'int64',
                            'sort' => true,
                            'optional' => false,
                        ],
                        [
                            'name' => 'index_name',
                            'type' => 'string',
                            'sort' => false,
                            'optional' => false,
                            'facet' => true,
                        ],
                    ],
                ],
                'search-parameters' => [
                    'query_by' => 'search_term',
                    'query_by_weights' => '1',
                    'title_attribute' => 'title',
                ],
            ],
        ],
    ],
];

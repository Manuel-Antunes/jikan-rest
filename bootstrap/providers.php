<?php

use App\Providers\AppServiceProvider;
use App\Providers\AuthServiceProvider;
use App\Providers\JikanEnumServiceProvider;
use App\Providers\SourceHeartbeatProvider;
use MLL\GraphiQL\GraphiQLServiceProvider;
use Nuwave\Lighthouse\CacheControl\CacheControlServiceProvider;
use Nuwave\Lighthouse\Federation\FederationServiceProvider;

return [
    AppServiceProvider::class,
    AuthServiceProvider::class,
    JikanEnumServiceProvider::class,
    SourceHeartbeatProvider::class,
    GraphiQLServiceProvider::class,
    CacheControlServiceProvider::class,
    FederationServiceProvider::class,
];

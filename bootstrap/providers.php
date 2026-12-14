<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Providers\AuthServiceProvider::class,
    App\Providers\JikanEnumServiceProvider::class,
    App\Providers\SourceHeartbeatProvider::class,
    MLL\GraphiQL\GraphiQLServiceProvider::class,
    Nuwave\Lighthouse\CacheControl\CacheControlServiceProvider::class,
    Nuwave\Lighthouse\Federation\FederationServiceProvider::class,
];

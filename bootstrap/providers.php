<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Providers\AuthServiceProvider::class,
    App\Providers\JikanEnumServiceProvider::class,
    App\Providers\SourceHeartbeatProvider::class,
    Nuwave\Lighthouse\Federation\FederationServiceProvider::class,
];

<?php

$db_username = env('DB_USERNAME', env('APP_ENV') === 'testing' ? '' : 'admin');
$dsn = 'mongodb://';
if (empty($db_username)) {
    $dsn .= env('DB_HOST', 'localhost').':'.env('DB_PORT', 27017).'/'.env('DB_ADMIN', 'admin');
} else {
    $dsn .= env('DB_USERNAME', 'admin').':'.env('DB_PASSWORD', '').'@'.env('DB_HOST', 'localhost').':'.env('DB_PORT', 27017).'/'.env('DB_ADMIN', 'admin');
}

return [
    'default' => env('DB_CONNECTION', 'mongodb'),

    'connections' => [
        'mongodb' => [
            'driver' => 'mongodb',
            // MONGODB_URI/MONGODB_DATABASE are set by the test container bootstrap
            // (bootstrap/integration.php); they take precedence over the DB_* vars.
            'dsn' => env('MONGODB_URI', $dsn),
            'database' => env('MONGODB_DATABASE', env('DB_DATABASE', 'jikan')),
        ],
    ],

    'redis' => [
        'client' => env('REDIS_CLIENT', 'predis'),
        'default' => [
            // a rediss:// (TLS) URL wins over host/port: the Upstash store of the Vercel marketplace exposes one
            'url' => env('REDIS_URL', env('KV_URL')),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'password' => env('REDIS_PASSWORD', null),
            'port' => env('REDIS_PORT', 6379),
            'database' => 0,
        ],
    ],

    'migrations' => 'migrations',
];

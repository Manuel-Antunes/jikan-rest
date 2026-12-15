<?php

use App\Http\Middleware\EndpointCacheTtlMiddleware;
use App\Http\Middleware\MicroCaching;
use App\Http\Middleware\SourceHeartbeatMonitor;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Jean85\PrettyVersions;

defined('JIKAN_PARSER_VERSION') or define(
    'JIKAN_PARSER_VERSION',
    (string) PrettyVersions::getVersion('jikan-me/jikan')
);

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        apiPrefix: '',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'microcaching' => MicroCaching::class,
            'source-health-monitor' => SourceHeartbeatMonitor::class,
            'cache-ttl' => EndpointCacheTtlMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('graphql') || $request->expectsJson(),
        );
    })
    ->create();

// Vercel's function filesystem is read-only except /tmp: point everything Laravel writes there (and log to stderr).
// Set before the config loads, and never over a value the deploy already provides. Per instance, rebuilt on a cold start.
if (getenv('VERCEL')) {
    $app->useStoragePath('/tmp/storage');
    foreach (['framework/cache/data', 'framework/views', 'framework/sessions', 'logs'] as $dir) {
        @mkdir("/tmp/storage/{$dir}", 0775, true);
    }

    foreach ([
        'APP_SERVICES_CACHE' => '/tmp/services.php',
        'APP_PACKAGES_CACHE' => '/tmp/packages.php',
        'APP_CONFIG_CACHE' => '/tmp/config.php',
        'APP_ROUTES_CACHE' => '/tmp/routes.php',
        'APP_EVENTS_CACHE' => '/tmp/events.php',
        'LIGHTHOUSE_SCHEMA_CACHE_PATH' => '/tmp/lighthouse-schema.php',
        'LOG_CHANNEL' => 'stderr',
    ] as $key => $value) {
        getenv($key) === false && putenv("{$key}={$value}");
    }
}

return $app;

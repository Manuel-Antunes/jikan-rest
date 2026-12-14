<?php

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

$rateLimitPerMinute = env('RATE_LIMIT_PER_MINUTE', 0);

if ($rateLimitPerMinute > 0) {
    RateLimiter::for('api', function ($request) use ($rateLimitPerMinute) {
        $proxy = $request->ip();

        return $proxy.':'.$rateLimitPerMinute.'-requests-per-minute';
    });

    RateLimiter::for('web', function ($request) use ($rateLimitPerMinute) {
        $proxy = $request->ip();

        return $proxy.':'.$rateLimitPerMinute.'-requests-per-minute';
    });
}

Route::get('/', function () {
    return response()->json([
        'author_url' => 'https://github.com/irfan-dahir',
        'discord_url' => 'http://discord.jikan.moe',
        'version' => env('APP_VERSION'),
        'parser_version' => JIKAN_PARSER_VERSION,
        'website_url' => 'https://jikan.moe',
        'documentation_url' => 'https://docs.api.jikan.moe/',
        'github_url' => 'https://github.com/jikan-me/jikan-rest',
        'parser_github_url' => 'https://github.com/jikan-me/jikan',
        'production_api_url' => 'https://api.jikan.moe/v4/',
        'status_url' => 'https://status.jikan.moe',
        'myanimelist_heartbeat' => [
            'status' => \App\Providers\SourceHeartbeatProvider::getHeartbeatStatus(),
            'score' => \App\Providers\SourceHeartbeatProvider::getHeartbeatScore(),
            'down' => \App\Providers\SourceHeartbeatProvider::isFailoverEnabled(),
            'last_downtime' => \App\Providers\SourceHeartbeatProvider::getLastDowntime()
        ]
    ]);
});

foreach (['v1', 'v2', 'v3'] as $discontinuedVersion) {
    Route::get("/{$discontinuedVersion}", function () {
        return response()
            ->json([
                'status' => 400,
                'type' => 'HttpException',
                'message' => 'This version is discontinued. Please check the documentation for supported version(s).',
                'error' => null
            ], 400);
    });
}

Route::prefix('v4')
    ->namespace('App\Http\Controllers\V4DB')
    ->middleware(['source-health-monitor', 'microcaching', 'cache-ttl'])
    ->group(__DIR__ . '/web.v4.php');
Route::get("/api/status", function () {
    return response()->json([
        'status' => 200,
        'message' => 'OK',
        'error' => null
    ]);
});

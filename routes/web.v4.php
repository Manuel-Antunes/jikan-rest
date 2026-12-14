<?php

use Illuminate\Support\Facades\Route;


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

Route::get('/anime', 'SearchController@anime');

Route::prefix('anime/{id}')
    ->whereNumber('id')
    ->group(function () {
        Route::get('/', 'AnimeController@main');
        Route::get('/full', 'AnimeController@full');
        Route::get('/characters', 'AnimeController@characters');
        Route::get('/staff', 'AnimeController@staff');
        Route::get('/episodes', 'AnimeController@episodes');

        Route::get('/episodes/{episodeId}', 'AnimeController@episode')
            ->whereNumber('episodeId');

        Route::get('/news', 'AnimeController@news');
        Route::get('/forum', 'AnimeController@forum');
        Route::get('/videos', 'AnimeController@videos');
        Route::get('/videos/episodes', 'AnimeController@videosEpisodes');
        Route::get('/pictures', 'AnimeController@pictures');
        Route::get('/statistics', 'AnimeController@stats');
        Route::get('/moreinfo', 'AnimeController@moreInfo');
        Route::get('/recommendations', 'AnimeController@recommendations');
        Route::get('/userupdates', 'AnimeController@userupdates');
        Route::get('/reviews', 'AnimeController@reviews');
        Route::get('/relations', 'AnimeController@relations');
        Route::get('/themes', 'AnimeController@themes');
        Route::get('/external', 'AnimeController@external');
        Route::get('/streaming', 'AnimeController@streaming');
    });

Route::get('/manga', 'SearchController@manga');

Route::prefix('manga/{id}')
    ->whereNumber('id')
    ->group(function () {
        Route::get('/', 'MangaController@main');
        Route::get('/full', 'MangaController@full');
        Route::get('/characters', 'MangaController@characters');
        Route::get('/news', 'MangaController@news');
        Route::get('/forum', 'MangaController@forum');
        Route::get('/pictures', 'MangaController@pictures');
        Route::get('/statistics', 'MangaController@stats');
        Route::get('/moreinfo', 'MangaController@moreInfo');
        Route::get('/recommendations', 'MangaController@recommendations');
        Route::get('/userupdates', 'MangaController@userupdates');
        Route::get('/reviews', 'MangaController@reviews');
        Route::get('/relations', 'MangaController@relations');
        Route::get('/external', 'MangaController@external');
    });

Route::get('/characters', 'SearchController@character');

Route::prefix('characters/{id}')
    ->whereNumber('id')
    ->group(function () {
        Route::get('/', 'CharacterController@main');
        Route::get('/full', 'CharacterController@full');
        Route::get('/anime', 'CharacterController@anime');
        Route::get('/voices', 'CharacterController@voices');
        Route::get('/manga', 'CharacterController@manga');
        Route::get('/pictures', 'CharacterController@pictures');
    });

Route::get('/people', 'SearchController@people');

Route::prefix('people/{id}')
    ->whereNumber('id')
    ->group(function () {
        Route::get('/', 'PersonController@main');
        Route::get('/full', 'PersonController@full');
        Route::get('/anime', 'PersonController@anime');
        Route::get('/voices', 'PersonController@voices');
        Route::get('/manga', 'PersonController@manga');
        Route::get('/pictures', 'PersonController@pictures');
    });


Route::prefix('seasons')->group(function () {
    Route::get('/', 'SeasonController@archive');
    Route::get('/now', 'SeasonController@now');
    Route::get('/upcoming', 'SeasonController@later');

    Route::get('/{year}/{season}', 'SeasonController@main')
        ->where([
            'year' => '[0-9]{4}',
            'season' => '[A-Za-z]+',
        ]);
});

Route::get('schedules/{filter?}', 'ScheduleController@main')
    ->where('filter', '[A-Za-z]+');

Route::get('/producers', 'SearchController@producers');

Route::prefix('producers')->group(function () {
    Route::get('/', 'SearchController@producers');

    Route::prefix('{id}')
        ->whereNumber('id')
        ->group(function () {
            Route::get('/', 'ProducerController@main');
            Route::get('/full', 'ProducerController@full');
            Route::get('/external', 'ProducerController@external');
        });
});

Route::prefix('magazines')->group(
    function () {
        Route::get('/', [
            'uses' => 'MagazineController@main',
        ]);
    }
);


Route::prefix('users')->group(function () {
    Route::get('/', 'SearchController@users');
    Route::get('/recentlyonline', 'UserController@recentlyOnline');
    Route::get('/userbyid/{id}', 'SearchController@userById')
        ->whereNumber('id');

    Route::prefix('{username}')
        ->where(['username' => '[\w\-]+'])
        ->group(function () {
            Route::get('/', 'UserController@profile');
            Route::get('/full', 'UserController@full');
            Route::get('/statistics', 'UserController@statistics');
            Route::get('/favorites', 'UserController@favorites');
            Route::get('/userupdates', 'UserController@userupdates');
            Route::get('/about', 'UserController@about');

            Route::get('/history/{type?}', 'UserController@history')
                ->where('type', '[A-Za-z]+');

            Route::get('/friends', 'UserController@friends');

            if (env('DISABLE_USER_LISTS') === false) {
                Route::get('/animelist/{status?}', 'UserController@animelist')
                    ->where('status', '[A-Za-z]+');

                Route::get('/mangalist/{status?}', 'UserController@mangalist')
                    ->where('status', '[A-Za-z]+');
            }

            Route::get('/recommendations', 'UserController@recommendations');
            Route::get('/reviews', 'UserController@reviews');
            Route::get('/clubs', 'UserController@clubs');
            Route::get('/external', 'UserController@external');
        });
});

Route::prefix('genres')->group(
    function () {

        Route::get('/anime', 'GenreController@anime');

        Route::get('/manga', 'GenreController@manga');
    }
);

Route::prefix('top')->group(
    function () {
        Route::get('/anime', 'TopController@anime');

        Route::get('/manga', 'TopController@manga');

        Route::get('/characters', 'TopController@characters');

        Route::get('/people', 'TopController@people');

        Route::get('/reviews', 'TopController@reviews');
    }
);

Route::get('/clubs', 'SearchController@clubs');

Route::prefix('clubs/{id}')
    ->whereNumber('id')
    ->group(function () {
        Route::get('/', 'ClubController@main');
        Route::get('/members', 'ClubController@members');
        Route::get('/staff', 'ClubController@staff');
        Route::get('/relations', 'ClubController@relations');
    });

Route::prefix('reviews')->group(
    function () {

        Route::get('/anime', 'ReviewsController@anime');

        Route::get('/manga', 'ReviewsController@manga');
    }
);

Route::prefix('recommendations')->group(
    function () {
        Route::get('/anime', 'RecommendationsController@anime');

        Route::get('/manga', 'RecommendationsController@manga');
    }
);

Route::prefix('watch')->group(
    function () {
        Route::get('/episodes', 'WatchController@recentEpisodes');

        Route::get('/episodes/popular', 'WatchController@popularEpisodes');

        Route::get('/promos', 'WatchController@recentPromos');

        Route::get('/promos/popular', 'WatchController@popularPromos');
    }
);

Route::prefix('random')->group(
    function () {
        Route::get('/anime', [
            'uses' => 'RandomController@anime',
        ]);

        Route::get('/manga', [
            'uses' => 'RandomController@manga',
        ]);

        Route::get('/characters', [
            'uses' => 'RandomController@characters',
        ]);

        Route::get('/people', [
            'uses' => 'RandomController@people',
        ]);

        Route::get('/users', [
            'uses' => 'RandomController@users',
        ]);
    }
);


Route::prefix('insights')->group(
    function () {
        Route::get('/', 'InsightsController@main');

        Route::get('/trends', 'InsightsController@trends');
    }
);

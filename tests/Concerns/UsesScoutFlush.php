<?php

namespace Tests\Concerns;

/**
 * @codeCoverageIgnore
 */
trait UsesScoutFlush
{
    protected array $searchIndexModelCleanupList = [
        'App\\Models\\Anime',
        'App\\Models\\Manga',
        'App\\Models\\Character',
        'App\\Models\\GenreAnime',
        'App\\Models\\GenreManga',
        'App\\Models\\Person',
        'App\\Models\\Club',
        'App\\Models\\Magazine',
        'App\\Models\\Producers',
        'App\\Models\\Profile',
    ];

    protected function setUpUsesScoutFlush(): void
    {
        $this->runScoutFlush();
    }

    protected function tearDownUsesScoutFlush(): void
    {
        $this->runScoutFlush();
    }

    private function runScoutFlush(): void
    {
        if (in_array(config('scout.driver'), [null, 'null', 'none', 'mongo'], true)) {
            return;
        }

        foreach ($this->searchIndexModelCleanupList as $model) {
            $this->artisan('scout:flush', [
                0 => $model,
            ]);
        }
    }
}

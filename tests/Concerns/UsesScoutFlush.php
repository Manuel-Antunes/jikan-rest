<?php

namespace Tests\Concerns;

/**
 * @codeCoverageIgnore
 */
trait UsesScoutFlush
{
    protected array $searchIndexModelCleanupList = [
        "App\\Anime",
        "App\\Manga",
        "App\\Character",
        "App\\GenreAnime",
        "App\\GenreManga",
        "App\\Person",
        "App\\Club",
        "App\\Magazine",
        "App\\Producers",
        "App\\Profile",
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
        if (in_array(config('scout.driver'), [null, 'null', 'none'], true)) {
            return;
        }

        foreach ($this->searchIndexModelCleanupList as $model) {
            $this->artisan('scout:flush', [
                0 => $model,
            ]);
        }
    }
}

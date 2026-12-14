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

    protected function setUpUsesRunScoutFlush(): void
    {
        $this->runScoutFlush();
    }

    protected function tearDownUsesRunScoutFlush(): void
    {
        $this->runScoutFlush();
    }


    private function runScoutFlush(): void
    {
        foreach ($this->searchIndexModelCleanupList as $model) {
            $this->artisan('scout:flush', [
                0 => $model,
            ]);
        }
    }
}

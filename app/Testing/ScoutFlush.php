<?php

namespace App\Testing;

/**
 * @codeCoverageIgnore
 */
trait ScoutFlush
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

    public function runScoutFlush(): void
    {
        foreach ($this->searchIndexModelCleanupList as $model) {
            $this->artisan('scout:flush', [
                0 => $model,
            ]);
        }
    }
}

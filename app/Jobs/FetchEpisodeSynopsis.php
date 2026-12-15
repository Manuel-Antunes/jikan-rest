<?php

namespace App\Jobs;

use App\GraphQL\Exceptions\CatalogNotFoundException;
use App\Support\AnimeDocuments;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * Stores the page of one episode (the only place MyAnimeList has its synopsis) under the same key the REST
 * /anime/{id}/episodes/{n} reads. Dispatched with afterResponse(): there is no queue worker to operate.
 */
final class FetchEpisodeSynopsis
{
    use Dispatchable;

    /** Seconds before an episode whose fetch did not store anything is asked for again. */
    public const REQUEST_TTL = 3600;

    public function __construct(private readonly int $animeId, private readonly int $number) {}

    public function handle(): void
    {
        try {
            AnimeDocuments::episode($this->animeId, $this->number);
        } catch (CatalogNotFoundException) {
            // nothing to store: a 404 is negative cached, an outage is asked again after REQUEST_TTL
        }
    }
}

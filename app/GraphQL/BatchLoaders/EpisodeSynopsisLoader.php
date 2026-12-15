<?php

namespace App\GraphQL\BatchLoaders;

use App\Jobs\FetchEpisodeSynopsis;
use App\Models\CachedDocument;
use App\Support\AnimeDocuments;
use GraphQL\Deferred;
use Illuminate\Support\Facades\Cache;

/**
 * The synopsis of the episodes of one level of the query, read with one query. It never scrapes while answering: the
 * episodes that have no document yet are fetched after the response (once per FetchEpisodeSynopsis::REQUEST_TTL).
 */
final class EpisodeSynopsisLoader
{
    /** @var array<string, array{int, int}> key => [anime id, episode number] */
    private array $pending = [];

    /** @var array<string, ?string> */
    private array $synopses = [];

    public function load(int $animeId, int $number): Deferred
    {
        $key = AnimeDocuments::key($animeId, 'episode', $number);
        $this->pending[$key] = [$animeId, $number];

        return new Deferred(function () use ($key): ?string {
            $this->run();

            return $this->synopses[$key];
        });
    }

    private function run(): void
    {
        $pending = $this->pending;
        $this->pending = [];
        if ($pending === []) {
            return;
        }

        $documents = CachedDocument::in(AnimeDocuments::collection('episode'))->newQuery()
            ->whereIn('request_hash', array_keys($pending))->get()->keyBy('request_hash');
        foreach ($pending as $key => [$animeId, $number]) {
            $this->synopses[$key] = $documents->get($key)?->synopsis;
            if (! $documents->has($key) && Cache::add("episode-synopsis:{$key}", true, FetchEpisodeSynopsis::REQUEST_TTL)) {
                FetchEpisodeSynopsis::dispatch($animeId, $number)->afterResponse();
            }
        }
    }
}

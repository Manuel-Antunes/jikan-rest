<?php

namespace App\GraphQL\BatchLoaders;

use App\GraphQL\Exceptions\CatalogNotFoundException;
use App\Models\CachedDocument;
use App\Support\AnimeDocuments;
use GraphQL\Deferred;

/**
 * Collects the animes of one level of the query whose part (characters, pictures, recommendations) is selected, reads
 * their documents with one query the first time a Deferred runs, and scrapes only the missing or expired ones. A
 * failing anime fails its own Deferred only.
 */
final class AnimePartLoader
{
    /** @var array<int, true> */
    private array $pending = [];

    /** @var array<int, CachedDocument|CatalogNotFoundException> */
    private array $loaded = [];

    /** @param  string  $part  `characters`, `pictures` or `recommendations`: what AnimeDocuments stores */
    public function __construct(private readonly string $part) {}

    public function load(int $animeId): Deferred
    {
        $this->pending[$animeId] = true;

        return new Deferred(function () use ($animeId): CachedDocument {
            $this->run();

            return ($document = $this->loaded[$animeId]) instanceof CatalogNotFoundException ? throw $document : $document;
        });
    }

    private function run(): void
    {
        $ids = array_keys($this->pending);
        $this->pending = [];
        if ($ids === []) {
            return;
        }

        $keys = array_map(fn (int $id): string => AnimeDocuments::key($id, $this->part), $ids);
        $documents = CachedDocument::resolveMany(
            AnimeDocuments::collection($this->part),
            array_combine($keys, array_map(fn (int $id): \Closure => AnimeDocuments::request($this->part, $id), $ids)),
        );
        foreach ($ids as $index => $id) {
            $this->loaded[$id] = $documents[$keys[$index]];
        }
    }
}

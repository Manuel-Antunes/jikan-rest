<?php

namespace App\GraphQL\BatchLoaders;

use App\GraphQL\Exceptions\CatalogNotFoundException;
use App\Models\CachedDocument;
use GraphQL\Deferred;

/**
 * Like AnimePartLoader for any document of a work (anime or manga) that `AnimeDocuments::spec()` or
 * `MangaDocuments::spec()` describes: the works of one level of the query that select the part are read with one
 * query the first time a Deferred runs, and only the missing or expired documents are scraped. A failing work fails
 * its own Deferred only. All the works of a loader share the collection (the field and the media fix it).
 */
final class WorkDocumentLoader
{
    /** @var array<int, true> */
    private array $pending = [];

    /** @var array<int, CachedDocument|CatalogNotFoundException> */
    private array $loaded = [];

    /** @param  \Closure(int): array{string, string, \Closure}  $spec  the collection, key and fetch of the document of a work */
    public function __construct(private readonly \Closure $spec) {}

    public function load(int $workId): Deferred
    {
        $this->pending[$workId] = true;

        return new Deferred(function () use ($workId): CachedDocument {
            $this->run();

            return ($document = $this->loaded[$workId]) instanceof CatalogNotFoundException ? throw $document : $document;
        });
    }

    private function run(): void
    {
        $ids = array_keys($this->pending);
        $this->pending = [];
        if ($ids === []) {
            return;
        }

        $collection = '';
        $keys = $fetches = [];
        foreach ($ids as $id) {
            [$collection, $key, $fetch] = ($this->spec)($id);
            $keys[$id] = $key;
            $fetches[$key] = $fetch;
        }

        $documents = CachedDocument::resolveMany($collection, $fetches);
        foreach ($ids as $id) {
            $this->loaded[$id] = $documents[$keys[$id]];
        }
    }
}

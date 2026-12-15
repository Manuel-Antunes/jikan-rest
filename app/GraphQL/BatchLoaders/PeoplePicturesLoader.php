<?php

namespace App\GraphQL\BatchLoaders;

use App\GraphQL\Exceptions\CatalogNotFoundException;
use App\Models\CachedDocument;
use App\Support\CharacterDocuments;
use App\Support\PersonDocuments;
use GraphQL\Deferred;

/**
 * Collects the characters (or the people) of one level of the query whose pictures are selected, reads their documents
 * with one query the first time a Deferred runs, and scrapes only the missing or expired ones. A failing entity fails
 * its own Deferred only.
 */
final class PeoplePicturesLoader
{
    /** @var array<int, true> */
    private array $pending = [];

    /** @var array<int, CachedDocument|CatalogNotFoundException> */
    private array $loaded = [];

    /** @param  class-string<CharacterDocuments|PersonDocuments>  $documents */
    public function __construct(private readonly string $documents) {}

    public function load(int $id): Deferred
    {
        $this->pending[$id] = true;

        return new Deferred(function () use ($id): CachedDocument {
            $this->run();

            return ($document = $this->loaded[$id]) instanceof CatalogNotFoundException ? throw $document : $document;
        });
    }

    private function run(): void
    {
        $ids = array_keys($this->pending);
        $this->pending = [];
        if ($ids === []) {
            return;
        }

        $keys = array_map($this->documents::picturesKey(...), $ids);
        $documents = CachedDocument::resolveMany(
            $this->documents::PICTURES_COLLECTION,
            array_combine($keys, array_map($this->documents::picturesRequest(...), $ids)),
        );
        foreach ($ids as $index => $id) {
            $this->loaded[$id] = $documents[$keys[$index]];
        }
    }
}

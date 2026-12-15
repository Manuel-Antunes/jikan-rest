<?php

namespace App\GraphQL\BatchLoaders;

use App\GraphQL\Exceptions\CatalogNotFoundException;
use App\Models\CachedDocument;
use GraphQL\Deferred;
use Jikan\MyAnimeList\MalClient;

/**
 * Collects the documents (a page of friends, of reviews, a club's members...) that one level of the query asks for, reads
 * them with one query per collection the first time a Deferred runs, and scrapes only the missing or expired ones. A
 * failing document fails its own Deferred only.
 */
final class CommunityDocumentLoader
{
    /** @var array<string, array<string, \Closure>> collection => key => what asks MyAnimeList for it */
    private array $pending = [];

    /** @var array<string, CachedDocument|CatalogNotFoundException> collection/key => the answer */
    private array $loaded = [];

    /** @param  \Closure(MalClient): mixed  $fetch */
    public function load(string $collection, string $key, \Closure $fetch): Deferred
    {
        $this->pending[$collection][$key] = $fetch;

        return new Deferred(function () use ($collection, $key): CachedDocument {
            $this->run();

            return ($document = $this->loaded["{$collection}/{$key}"]) instanceof CatalogNotFoundException ? throw $document : $document;
        });
    }

    private function run(): void
    {
        [$pending, $this->pending] = [$this->pending, []];
        foreach ($pending as $collection => $fetches) {
            foreach (CachedDocument::resolveMany($collection, $fetches) as $key => $document) {
                $this->loaded["{$collection}/{$key}"] = $document;
            }
        }
    }
}

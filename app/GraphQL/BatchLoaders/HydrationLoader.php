<?php

namespace App\GraphQL\BatchLoaders;

use App\Contracts\HydratedModel;
use App\GraphQL\Exceptions\CatalogNotFoundException;
use GraphQL\Deferred;
use Illuminate\Database\Eloquent\Model;

/**
 * Collects the nodes of one level of the query that need their document and loads them all at once,
 * the first time one of their Deferreds runs. @see \App\GraphQL\Directives\HydrateDirective
 */
final class HydrationLoader
{
    /** @var array<int|string, array<int, Model&HydratedModel>> hydrationKey => spl_object_id => node */
    private array $pending = [];

    private bool $needsDetail = false;

    /** @var array<int, \Throwable> spl_object_id of the node => why it could not be hydrated */
    private array $failures = [];

    /** @param  class-string<Model>  $modelClass a model using HasCrawlerSync and Hydratable (an entity with a page of its own) */
    public function __construct(private readonly string $modelClass) {}

    /** @param  Model&HydratedModel  $node */
    public function load(Model $node, bool $needsDetail): Deferred
    {
        $this->pending[$node->hydrationKey()][spl_object_id($node)] = $node;
        $this->needsDetail = $this->needsDetail || $needsDetail;

        return new Deferred(function () use ($node) {
            $this->run();

            if ($failure = $this->failures[spl_object_id($node)] ?? null) {
                throw $failure;
            }

            return $node;
        });
    }

    private function run(): void
    {
        if ($this->pending === []) {
            return;
        }
        [$pending, $needsDetail] = [$this->pending, $this->needsDetail];
        [$this->pending, $this->needsDetail] = [[], false];

        try {
            // not array_keys(): a username of digits would turn into an int
            $ids = array_values(array_map(fn (array $nodes) => array_values($nodes)[0]->hydrationKey(), $pending));
            $documents = $this->modelClass::resolveFreshMany($ids, $needsDetail);
        } catch (\Throwable $e) { // never leave a node unhydrated and silent
            foreach ($pending as $nodes) {
                foreach (array_keys($nodes) as $oid) {
                    $this->failures[$oid] = $e;
                }
            }

            return;
        }

        foreach ($pending as $id => $nodes) {
            foreach ($nodes as $oid => $node) {
                $document = $documents[$id];
                match (true) {
                    $document === null => $this->failures[$oid] = CatalogNotFoundException::notFound(),
                    $document instanceof CatalogNotFoundException => $this->failures[$oid] = $document,
                    default => $node->hydrateFrom($document),
                };
            }
        }
    }
}

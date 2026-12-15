<?php

namespace App\Contracts;

use Illuminate\Database\Eloquent\Model;

/**
 * A model that GraphQL loads on demand, from stubs and MyAnimeList list items: what the Hydratable trait gives.
 * The type the generic code (Feed, HydrationLoader, NodeStubs) asks of an entity model.
 */
interface HydratedModel
{
    /** @param  array<string, mixed>  $item  a serialized item of a MyAnimeList list page */
    public static function upsertSummary(array $item): static;

    /** The column a node is looked up by. */
    public static function keyColumn(): string;

    /** The node a global id names: only the id, no database access. */
    public static function stubFor(int|string $key): static;

    /** The value of `keyColumn()` of the node. */
    public function hydrationKey(): int|string;

    /** Becomes the stored document: same attributes, and knows as much as the document does. */
    public function hydrateFrom(Model $document): void;
}

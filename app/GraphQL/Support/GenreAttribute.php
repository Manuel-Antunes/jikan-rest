<?php

namespace App\GraphQL\Support;

use App\GraphQL\Exceptions\CatalogNotFoundException;

/**
 * A field of a `Genre` that the node of `node(id)` does not carry (it holds the id only): answered from the genre as
 * the work cited it, else from MyAnimeList's list of genres of its media.
 */
abstract class GenreAttribute
{
    /** The key of the genre array. */
    abstract protected function attribute(): string;

    /** @param  array<string, mixed>  $root */
    public function __invoke(array $root): mixed
    {
        return array_key_exists($this->attribute(), $root) ? $root[$this->attribute()] : $this->loaded($root)[$this->attribute()] ?? null;
    }

    /**
     * @param  array<string, mixed>  $root
     * @return array<string, mixed>
     */
    protected function loaded(array $root): array
    {
        return GenreCatalog::of($root['media'])->find($root['mal_id']) ?? throw CatalogNotFoundException::notFound();
    }
}

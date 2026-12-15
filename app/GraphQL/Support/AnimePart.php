<?php

namespace App\GraphQL\Support;

use App\GraphQL\BatchLoaders\AnimePartLoader;
use App\Models\Anime;
use App\Models\CachedDocument;
use App\Support\AnimeDocuments;
use GraphQL\Executor\Promise\Adapter\SyncPromise;
use Nuwave\Lighthouse\Execution\BatchLoader\BatchLoaderRegistry;
use Nuwave\Lighthouse\Execution\ResolveInfo;

/**
 * A list of an Anime kept in a document of its own (characters, pictures, recommendations) as a connection: the
 * animes of one level of the query share one AnimePartLoader. The document is the one the REST /v4/anime/{id}/...
 * route stores, under the same key.
 */
abstract class AnimePart
{
    /** The part of the key (`anime:{id}:{part}`), which AnimeDocuments knows: `characters`, `pictures`, `recommendations`. */
    abstract protected function part(): string;

    /** @return list<array<string, mixed>> the edges of the document without cursor, in the order they are listed */
    abstract protected function edges(CachedDocument $document): array;

    /** @return list<array<string, mixed>> the edges of the document of one anime, read now (for a root query) */
    public function edgesOf(int $animeId): array
    {
        return $this->edges(AnimeDocuments::part($this->part(), $animeId));
    }

    /** @param  array{first: int, after?: ?string}  $args */
    public function __invoke(Anime $root, array $args, mixed $context, ResolveInfo $info): SyncPromise
    {
        $loader = BatchLoaderRegistry::instance(
            $info->path,
            fn (): AnimePartLoader => new AnimePartLoader($this->part()),
        );

        return $loader->load((int) $root->mal_id)
            ->then(fn (CachedDocument $document): array => ArrayConnection::make($this->edges($document), $args));
    }
}

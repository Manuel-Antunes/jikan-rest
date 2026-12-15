<?php

namespace App\GraphQL\Support;

use App\GraphQL\BatchLoaders\WorkDocumentLoader;
use App\Models\Anime;
use App\Models\CachedDocument;
use App\Models\Manga;
use App\Support\AnimeDocuments;
use App\Support\MangaDocuments;
use GraphQL\Executor\Promise\Adapter\SyncPromise;
use Nuwave\Lighthouse\Execution\BatchLoader\BatchLoaderRegistry;
use Nuwave\Lighthouse\Execution\ResolveInfo;

/**
 * A field of an Anime or a Manga answered by one document of its own (statistics, more info, forum, staff...). The works
 * of one level of the query share one WorkDocumentLoader, so a list of 25 works selecting the field reads the documents
 * with one query. The documents are the ones the REST routes store, under the same keys (AnimeDocuments, MangaDocuments).
 */
abstract class WorkPart
{
    /** The part of the document: what `AnimeDocuments::spec()` and `MangaDocuments::spec()` know. */
    abstract protected function part(): string;

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed> the variant of the document the arguments ask for (the `$options` of spec())
     */
    protected function options(array $args): array
    {
        return [];
    }

    /** @param  array<string, mixed>  $args */
    abstract protected function shape(CachedDocument $document, Anime|Manga $work, array $args): mixed;

    /** The work the field belongs to: the root itself, unless the root is a value that holds it. */
    protected function work(mixed $root): Anime|Manga
    {
        return $root;
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array{string, string, \Closure} the collection, key and fetch of a document of the work
     */
    public static function spec(Anime|Manga $work, string $part, int $page = 1, array $options = []): array
    {
        $id = (int) $work->getAttribute('mal_id');

        return $work instanceof Anime ? AnimeDocuments::spec($part, $id, $page, $options) : MangaDocuments::spec($part, $id, $page, $options);
    }

    /** @param  array<string, mixed>  $args */
    public function __invoke(mixed $root, array $args, mixed $context, ResolveInfo $info): SyncPromise
    {
        $work = $this->work($root);
        $options = $this->options($args);
        $loader = BatchLoaderRegistry::instance(
            [...$info->path, $work::class], // the animes and the mangas of a list of Work are different documents
            fn (): WorkDocumentLoader => new WorkDocumentLoader(fn (int $id): array => self::spec($work::stubFor($id), $this->part(), 1, $options)),
        );

        return $loader->load((int) $work->getAttribute('mal_id'))->then(fn (CachedDocument $document): mixed => $this->shape($document, $work, $args));
    }
}

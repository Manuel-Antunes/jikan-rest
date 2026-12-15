<?php

namespace App\GraphQL\Support;

use App\GraphQL\BatchLoaders\PeoplePicturesLoader;
use App\Models\CachedDocument;
use App\Support\CharacterDocuments;
use App\Support\PersonDocuments;
use GraphQL\Executor\Promise\Adapter\SyncPromise;
use Nuwave\Lighthouse\Execution\BatchLoader\BatchLoaderRegistry;
use Nuwave\Lighthouse\Execution\ResolveInfo;

/**
 * `pictures(first, after)` of a Character or Person: the gallery document the REST `/pictures` route stores, under the
 * same key. It needs only the id, so the entities of one level of the query share one PeoplePicturesLoader and none
 * of them is crawled for it.
 */
abstract class PeoplePictures
{
    /** @return class-string<CharacterDocuments|PersonDocuments> */
    abstract protected function documents(): string;

    /** @param  array{first: int, after?: ?string}  $args */
    public function __invoke(mixed $root, array $args, mixed $context, ResolveInfo $info): SyncPromise
    {
        $loader = BatchLoaderRegistry::instance(
            $info->path,
            fn (): PeoplePicturesLoader => new PeoplePicturesLoader($this->documents()),
        );

        return $loader->load((int) data_get($root, 'mal_id'))->then(fn (CachedDocument $document): array => ArrayConnection::make(
            array_map(fn (array $picture): array => ['node' => $picture], $document->pictures ?? []),
            $args,
        ));
    }
}

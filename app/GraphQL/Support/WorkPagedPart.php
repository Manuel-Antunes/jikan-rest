<?php

namespace App\GraphQL\Support;

use App\GraphQL\BatchLoaders\WorkDocumentLoader;
use App\Models\Anime;
use App\Models\CachedDocument;
use App\Models\Manga;
use GraphQL\Executor\Promise\Adapter\SyncPromise;
use Nuwave\Lighthouse\Execution\BatchLoader\BatchLoaderRegistry;
use Nuwave\Lighthouse\Execution\ResolveInfo;

/**
 * A connection of an Anime or a Manga over a list MyAnimeList pages (reviews, news, user updates, episode videos). The
 * first page of the works of one level of the query is batched (WorkDocumentLoader); the next ones are read only when
 * `first`/`after` reach them (WorkPages).
 */
abstract class WorkPagedPart extends WorkPart
{
    /** Where the document keeps its list (`results` for most). */
    protected function items(): string
    {
        return 'results';
    }

    /**
     * @param  array<string, mixed>  $item  an item of the document, as MyAnimeList's serialized item
     */
    protected function node(array $item, Anime|Manga $work): mixed
    {
        return $item;
    }

    /**
     * What an item that does not carry its work needs to name it (`Review.work`, `ListUpdate.work`): the work as a
     * citation with whatever the node knows about it.
     *
     * @return array{entry: array<string, mixed>}
     */
    protected static function entry(Anime|Manga $work): array
    {
        return ['entry' => array_filter([
            'mal_id' => (int) $work->getAttribute('mal_id'),
            'type' => $work instanceof Anime ? 'anime' : 'manga',
            'title' => $work->getAttribute('title'),
            'url' => $work->getAttribute('url'),
            'images' => $work->getAttribute('images'),
        ], fn (mixed $value): bool => $value !== null)];
    }

    protected function shape(CachedDocument $document, Anime|Manga $work, array $args): mixed
    {
        throw new \LogicException('A paged part builds its connection in __invoke().');
    }

    public function __invoke(mixed $root, array $args, mixed $context, ResolveInfo $info): SyncPromise
    {
        $work = $this->work($root);
        $options = $this->options($args);
        $loader = BatchLoaderRegistry::instance(
            [...$info->path, $work::class],
            fn (): WorkDocumentLoader => new WorkDocumentLoader(fn (int $id): array => self::spec($work::stubFor($id), $this->part(), 1, $options)),
        );

        return $loader->load((int) $work->getAttribute('mal_id'))->then(fn (CachedDocument $first): array => WorkPages::connection(
            $first,
            fn (int $page): CachedDocument => CachedDocument::resolve(...self::spec($work, $this->part(), $page, $options)),
            fn (array $item): mixed => $this->node($item, $work),
            $args,
            $this->items(),
        ));
    }
}

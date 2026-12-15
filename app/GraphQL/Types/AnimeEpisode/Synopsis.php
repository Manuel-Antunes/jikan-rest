<?php

namespace App\GraphQL\Types\AnimeEpisode;

use App\GraphQL\BatchLoaders\EpisodeSynopsisLoader;
use GraphQL\Deferred;
use Nuwave\Lighthouse\Execution\BatchLoader\BatchLoaderRegistry;
use Nuwave\Lighthouse\Execution\ResolveInfo;

/** The list of episodes does not carry it: it is read from the episode document, or fetched after the response. */
final class Synopsis
{
    /** @param  array{anime_id: int, mal_id: int}  $episode */
    public function __invoke(array $episode, array $args, mixed $context, ResolveInfo $info): Deferred
    {
        return BatchLoaderRegistry::instance($info->path, fn (): EpisodeSynopsisLoader => new EpisodeSynopsisLoader)
            ->load($episode['anime_id'], $episode['mal_id']);
    }
}

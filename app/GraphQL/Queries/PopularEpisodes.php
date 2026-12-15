<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\WatchFeed;
use Nuwave\Lighthouse\Execution\ResolveInfo;

final class PopularEpisodes
{
    public function __invoke(mixed $root, array $args, mixed $context, ResolveInfo $info): mixed
    {
        return WatchFeed::episodes(popular: true)->edges($info);
    }
}

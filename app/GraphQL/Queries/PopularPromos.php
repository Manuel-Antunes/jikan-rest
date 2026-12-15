<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\WatchFeed;
use Nuwave\Lighthouse\Execution\ResolveInfo;

final class PopularPromos
{
    public function __invoke(mixed $root, array $args, mixed $context, ResolveInfo $info): mixed
    {
        return WatchFeed::promos(popular: true)->edges($info)->then(fn (array $edges): array => array_column($edges, 'node'));
    }
}

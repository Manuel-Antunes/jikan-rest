<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\WatchFeed;
use Nuwave\Lighthouse\Execution\ResolveInfo;

final class RecentPromos
{
    /** @param  array{first?: ?int, after?: ?string}  $args */
    public function __invoke(mixed $root, array $args, mixed $context, ResolveInfo $info): mixed
    {
        return WatchFeed::promos(popular: false)->connection(['first' => $args['first'] ?? 20] + $args, $info);
    }
}

<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\ScheduleFeed;

final class Schedule
{
    public function __invoke(mixed $root, array $args): array
    {
        return ScheduleFeed::connection($args);
    }
}

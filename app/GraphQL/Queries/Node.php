<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\NodeStubs;

final class Node
{
    public function __construct(private readonly NodeStubs $nodes) {}

    /** @param  array{id: string}  $args */
    public function __invoke(mixed $root, array $args): mixed
    {
        return $this->nodes->find($args['id']);
    }
}

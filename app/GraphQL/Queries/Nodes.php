<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\NodeStubs;

final class Nodes
{
    public function __construct(private readonly NodeStubs $nodes) {}

    /**
     * @param  array{ids: string[]}  $args
     * @return list<mixed>
     */
    public function __invoke(mixed $root, array $args): array
    {
        return array_map($this->nodes->find(...), $args['ids']);
    }
}

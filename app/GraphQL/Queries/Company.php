<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\CatalogLookup;
use App\Models\Producers;

final class Company
{
    /** @param  array{by: array{id?: ?array{0: string, 1: string}, malId?: ?int}}  $args */
    public function __invoke(mixed $root, array $args): Producers
    {
        return CatalogLookup::find(Producers::class, 'Company', $args['by']);
    }
}

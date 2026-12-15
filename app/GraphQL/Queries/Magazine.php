<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\CatalogLookup;
use App\Models\Magazine as MagazineModel;

final class Magazine
{
    /** @param  array{by: array{id?: ?array{0: string, 1: string}, malId?: ?int}}  $args */
    public function __invoke(mixed $root, array $args): MagazineModel
    {
        return CatalogLookup::find(MagazineModel::class, 'Magazine', $args['by']);
    }
}

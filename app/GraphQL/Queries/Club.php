<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Exceptions\CatalogNotFoundException;
use App\Models\Club as ClubModel;

final class Club
{
    /** @param  array{by: array{id?: ?array{0: string, 1: string}, malId?: ?int}}  $args `id` arrives decoded by `@globalId(decode: ARRAY)` */
    public function __invoke(mixed $root, array $args): ClubModel
    {
        // ClubByValidator guarantees exactly one key
        $malId = $args['by']['malId'] ?? null;
        if (($id = $args['by']['id'] ?? null) !== null) {
            [$type, $decoded] = $id;
            $malId = $type === 'Club' && ctype_digit(trim($decoded)) ? (int) $decoded : throw CatalogNotFoundException::notFound();
        }

        $club = ClubModel::resolveFreshMany([$malId])[$malId];

        return match (true) {
            $club instanceof CatalogNotFoundException => throw $club,
            $club === null => throw CatalogNotFoundException::notFound(),
            default => $club,
        };
    }
}

<?php

namespace App\GraphQL\Support;

use App\GraphQL\Exceptions\CatalogNotFoundException;
use App\Models\Character;
use App\Models\Person;

/** `character(by)` and `person(by)`: the entity of exactly one key, crawled when the base has it missing or expired. */
final class PeopleLookup
{
    /**
     * @param  class-string<Character|Person>  $model
     * @param  array{id?: ?array{0: string, 1: string}, malId?: ?int}  $by  `id` arrives decoded by `@globalId(decode: ARRAY)`; the validator guarantees exactly one key
     *
     * @throws CatalogNotFoundException
     */
    public static function find(string $model, array $by): Character|Person
    {
        $malId = $by['malId'] ?? null;
        if (($id = $by['id'] ?? null) !== null) {
            [$type, $decoded] = $id;
            $malId = $type === class_basename($model) && ctype_digit(trim($decoded)) ? (int) $decoded : null;
        }
        if ($malId === null || $malId < 1) {
            throw CatalogNotFoundException::notFound();
        }

        // eager, so that NOT_FOUND comes out on the root field
        $entity = $model::resolveFreshMany([$malId])[$malId];

        return match (true) {
            $entity instanceof CatalogNotFoundException => throw $entity,
            $entity === null => throw CatalogNotFoundException::notFound(),
            default => $entity,
        };
    }
}

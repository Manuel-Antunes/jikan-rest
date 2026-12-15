<?php

namespace App\GraphQL\Support;

use App\GraphQL\Exceptions\CatalogNotFoundException;
use Illuminate\Database\Eloquent\Model;

/** `company(by)` and `magazine(by)`: the entity of exactly one key, loaded now so that NOT_FOUND comes out on the root field. */
final class CatalogLookup
{
    /**
     * @template T of Model
     *
     * @param  class-string<T>  $model  a model using HasCrawlerSync
     * @param  string  $type  the GraphQL type, which the global id must name
     * @param  array{id?: ?array{0: string, 1: string}, malId?: ?int}  $by  `id` arrives decoded by `@globalId(decode: ARRAY)`; the validator guarantees one key
     * @return T
     *
     * @throws CatalogNotFoundException
     */
    public static function find(string $model, string $type, array $by): Model
    {
        if (($id = $by['id'] ?? null) !== null) {
            [$decodedType, $key] = $id;
            $malId = $decodedType === $type && ctype_digit(trim($key)) ? (int) $key : throw CatalogNotFoundException::notFound();
        }
        $malId ??= $by['malId'];

        $found = $model::resolveFreshMany([$malId])[$malId]; // @phpstan-ignore staticMethod.notFound (HasCrawlerSync has no contract)
        if ($found instanceof CatalogNotFoundException) {
            throw $found;
        }

        return $found ?? throw CatalogNotFoundException::notFound();
    }
}

<?php

namespace App\GraphQL\Support;

use App\Contracts\HydratedModel;
use Illuminate\Database\Eloquent\Model;
use Nuwave\Lighthouse\Federation\BatchedEntityResolver;
use Nuwave\Lighthouse\GlobalId\GlobalId;

/**
 * `_entities` for Company and Magazine. A representation carries `malId` (the number) or `id` (the global id).
 * No I/O: `@hydrate` loads what the gateway selects. A global id of another type, or a malformed one, answers null.
 */
abstract class CatalogEntityResolver implements BatchedEntityResolver
{
    /** @return class-string<Model&HydratedModel> */
    abstract protected function model(): string;

    /** The GraphQL type, which the global id must name. */
    abstract protected function type(): string;

    public function __construct(private readonly GlobalId $globalId) {}

    public function __invoke(array $representations): iterable
    {
        $model = $this->model();

        return array_map(function (array $representation) use ($model) {
            $malId = $representation['malId'] ?? $this->malIdOf($representation['id'] ?? null);

            return $malId === null ? null : $model::stubFor((int) $malId);
        }, $representations);
    }

    private function malIdOf(mixed $globalId): ?int
    {
        if (! is_string($globalId)) {
            return null;
        }
        try {
            [$type, $id] = $this->globalId->decode($globalId);
        } catch (\Throwable) { // malformed: it is not an id of ours
            return null;
        }

        return $type === $this->type() && ctype_digit(trim($id)) ? (int) $id : null;
    }
}

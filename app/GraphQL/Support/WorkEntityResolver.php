<?php

namespace App\GraphQL\Support;

use App\Models\Anime;
use App\Models\Manga;
use Nuwave\Lighthouse\Federation\BatchedEntityResolver;
use Nuwave\Lighthouse\GlobalId\GlobalId;

/**
 * `_entities` for Anime and Manga. A representation carries `malId` (the number) or `id` (the global id).
 * No I/O: `@hydrate` loads what the gateway selects. A global id of another type, or a malformed one, answers null.
 */
abstract class WorkEntityResolver implements BatchedEntityResolver
{
    /** @return class-string<Anime|Manga> */
    abstract protected function model(): string;

    public function __construct(private readonly GlobalId $globalId) {}

    public function __invoke(array $representations): iterable
    {
        $model = $this->model();

        return array_map(function (array $representation) use ($model) {
            $malId = $representation['malId'] ?? $this->malIdOf($representation['id'] ?? null, class_basename($model));

            return $malId === null ? null : $model::stub(['mal_id' => (int) $malId], []);
        }, $representations);
    }

    private function malIdOf(mixed $globalId, string $type): ?int
    {
        if (! is_string($globalId)) {
            return null;
        }
        try {
            [$decodedType, $id] = $this->globalId->decode($globalId);
        } catch (\Throwable) { // malformed: it is not an id of ours
            return null;
        }

        return $decodedType === $type && ctype_digit(trim($id)) ? (int) $id : null;
    }
}

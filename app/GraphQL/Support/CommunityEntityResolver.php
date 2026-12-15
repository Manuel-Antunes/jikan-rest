<?php

namespace App\GraphQL\Support;

use App\Models\Club;
use App\Models\Profile;
use Nuwave\Lighthouse\Federation\BatchedEntityResolver;
use Nuwave\Lighthouse\GlobalId\GlobalId;

/**
 * `_entities` for MyAnimeListUser (keyed by `username`) and Club (by `malId`); both also by the global `id`. No I/O:
 * `@hydrate` loads what the gateway selects. A global id of another type, or a malformed one, answers null.
 */
abstract class CommunityEntityResolver implements BatchedEntityResolver
{
    /** The type of the global id. */
    abstract protected function type(): string;

    /** The stub of the key the representation names (the `username`, or the number `malId`), or the key in the global id. */
    abstract protected function stub(string $key): Profile|Club|null;

    /** The field of the representation that holds the key besides `id`. */
    abstract protected function field(): string;

    public function __construct(private readonly GlobalId $globalId) {}

    public function __invoke(array $representations): iterable
    {
        return array_map(function (array $representation): Profile|Club|null {
            $key = $representation[$this->field()] ?? $this->keyOf($representation['id'] ?? null);

            return is_string($key) || is_int($key) ? $this->stub((string) $key) : null;
        }, $representations);
    }

    private function keyOf(mixed $globalId): ?string
    {
        if (! is_string($globalId)) {
            return null;
        }
        try {
            [$type, $key] = $this->globalId->decode($globalId);
        } catch (\Throwable) { // malformed: it is not an id of ours
            return null;
        }

        return $type === $this->type() ? $key : null;
    }
}

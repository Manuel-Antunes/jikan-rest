<?php

namespace App\GraphQL\Types\Manga;

use App\Models\Magazine;
use App\Models\Manga;

/** `serializations`: the magazines of the manga document, as stubs (`@hydrate` loads what is selected). */
final class Serializations
{
    private const KNOWN = ['id', 'malId', 'name', 'url'];

    public function __invoke(Manga $root): array
    {
        return array_map(fn (array $magazine): Magazine => Magazine::stub([
            'mal_id' => (int) $magazine['mal_id'], 'name' => $magazine['name'] ?? null, 'url' => $magazine['url'] ?? null,
        ], self::KNOWN), $root->serializations ?? []);
    }
}

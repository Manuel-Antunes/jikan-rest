<?php

namespace App\GraphQL\Support;

use App\Models\Anime;
use App\Models\Producers;

/**
 * `studios`, `producers` and `licensors` of an Anime: the companies of the anime document as the stubs `@hydrate`
 * loads on demand, with what the citation carries (name and url), no I/O.
 */
abstract class CompanyCitations
{
    private const KNOWN = ['id', 'malId', 'name', 'url'];

    /** The attribute of the anime document that lists the companies. */
    abstract protected function attribute(): string;

    /** @return ?list<Producers> */
    public function __invoke(Anime $root): ?array
    {
        $companies = $root->{$this->attribute()};

        return $companies === null ? null : array_map(fn (array $company): Producers => Producers::stub([
            'mal_id' => (int) $company['mal_id'], 'name' => $company['name'] ?? null, 'url' => $company['url'] ?? null,
        ], self::KNOWN), $companies);
    }
}

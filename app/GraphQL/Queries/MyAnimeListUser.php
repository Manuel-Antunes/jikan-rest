<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Exceptions\CatalogNotFoundException;
use App\Models\Profile;

final class MyAnimeListUser
{
    /** @param  array{by: array{id?: ?array{0: string, 1: string}, username?: ?string}}  $args `id` arrives decoded by `@globalId(decode: ARRAY)` */
    public function __invoke(mixed $root, array $args): Profile
    {
        // MyAnimeListUserByValidator guarantees exactly one key
        $username = $args['by']['username'] ?? null;
        if (($id = $args['by']['id'] ?? null) !== null) {
            [$type, $decoded] = $id;
            $username = $type === 'MyAnimeListUser' && $decoded !== '' ? $decoded : throw CatalogNotFoundException::notFound();
        }

        // eager, so that NOT_FOUND comes out on the root field (a name MyAnimeList cannot have is a 404 of the crawl)
        $profile = Profile::resolveFreshMany([$username])[$username];

        return match (true) {
            $profile instanceof CatalogNotFoundException => throw $profile,
            $profile === null => throw CatalogNotFoundException::notFound(),
            default => $profile,
        };
    }
}

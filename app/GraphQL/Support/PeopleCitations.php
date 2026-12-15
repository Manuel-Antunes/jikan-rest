<?php

namespace App\GraphQL\Support;

use App\Models\Anime;
use App\Models\Character;
use App\Models\Manga;
use App\Models\Person;

/**
 * What a page of a character or a person cites (an anime, a manga, a character, a person) as the stubs `@hydrate`
 * loads on demand: only what the citation carries, no I/O.
 */
final class PeopleCitations
{
    private const WORK = ['id', 'malId', 'url', 'title', 'images', 'imageUrl'];

    private const PERSON = ['id', 'malId', 'name', 'url', 'images'];

    /** @param  array<string, mixed>  $meta */
    public static function anime(array $meta): Anime
    {
        return Anime::stub(self::attributes($meta, 'title'), self::WORK);
    }

    /** @param  array<string, mixed>  $meta */
    public static function manga(array $meta): Manga
    {
        return Manga::stub(self::attributes($meta, 'title'), self::WORK);
    }

    /** @param  array<string, mixed>  $meta */
    public static function character(array $meta): Character
    {
        return Character::stub(self::attributes($meta, 'name'), self::PERSON);
    }

    /** @param  array<string, mixed>  $meta */
    public static function person(array $meta): Person
    {
        return Person::stub(self::attributes($meta, 'name'), self::PERSON);
    }

    /** What MyAnimeList writes in one string (`Director, Key Animation (eps 1, 3)`) as a list: a comma inside parentheses stays. */
    public static function positions(?string $position): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/,(?![^()]*\))/', (string) $position))));
    }

    /** @return array<string, mixed> */
    private static function attributes(array $meta, string $nameField): array
    {
        return array_filter([
            'mal_id' => (int) $meta['mal_id'],
            'url' => $meta['url'] ?? null,
            $nameField => $meta[$nameField] ?? null,
            'images' => $meta['images'] ?? null,
        ], fn ($value) => $value !== null);
    }
}

<?php

namespace App\GraphQL\Support;

use App\Models\Anime;
use App\Models\Character;
use App\Models\Club;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Profile;

/**
 * The nodes a community item cites (a member, a work, a character...) as stubs, with no I/O: `@hydrate` loads what
 * the query selects. What the citation carries is what the stub knows.
 */
final class CommunityNodes
{
    private const WORK_KNOWN = ['id', 'malId', 'url', 'title', 'images', 'imageUrl'];

    private const NAMED_KNOWN = ['id', 'malId', 'name', 'url', 'images'];

    /**
     * The member a citation names: `username`, and `url`, `images` and `last_online` when it carries them.
     *
     * @param  array<string, mixed>|null  $meta
     */
    public static function user(?array $meta): ?Profile
    {
        $username = $meta['username'] ?? null;
        if (! is_string($username) || $username === '') {
            return null;
        }
        $carried = array_filter(
            ['url' => $meta['url'] ?? null, 'images' => $meta['images'] ?? null, 'last_online' => $meta['last_online'] ?? null],
            fn (mixed $value): bool => $value !== null,
        );
        $known = ['id', 'username', ...array_keys($carried)];

        return Profile::stub(
            ['internal_username' => $username, 'username' => $username, ...$carried],
            array_map(fn (string $field): string => $field === 'last_online' ? 'lastOnline' : $field, $known),
        );
    }

    /** The anime or manga an entry (`mal_id`, `url`, `title` or `name`, `images`) names; `$type` says which when the entry does not. */
    public static function work(?array $entry, ?string $type = null): Anime|Manga|null
    {
        return match ($type ?? self::typeOf($entry ?? [])) {
            'anime' => self::stub(Anime::class, $entry),
            'manga' => self::stub(Manga::class, $entry),
            default => null,
        };
    }

    /** A club a member's page cites: `mal_id`, `name`, `url`. */
    public static function club(array $entry): Club
    {
        return Club::stub(self::attributes($entry, 'name'), ['id', 'malId', 'name', 'url']);
    }

    public static function character(array $entry): Character
    {
        return Character::stub(self::attributes($entry, 'name'), self::NAMED_KNOWN);
    }

    public static function person(array $entry): Person
    {
        return Person::stub(self::attributes($entry, 'name'), self::NAMED_KNOWN);
    }

    /** `anime` or `manga`: the `type` of the entry, else the page its `url` points at. */
    public static function typeOf(array $entry): ?string
    {
        $type = strtolower((string) ($entry['type'] ?? ''));

        return in_array($type, ['anime', 'manga'], true)
            ? $type
            : (preg_match('~myanimelist\.net/(anime|manga)/~', (string) ($entry['url'] ?? ''), $m) ? $m[1] : null);
    }

    /** @param  class-string<Anime|Manga>  $model */
    private static function stub(string $model, array $entry): Anime|Manga|null
    {
        return isset($entry['mal_id']) ? $model::stub(self::attributes($entry, 'title'), self::WORK_KNOWN) : null;
    }

    /** @return array<string, mixed> */
    private static function attributes(array $entry, string $nameField): array
    {
        return array_filter([
            'mal_id' => (int) $entry['mal_id'],
            'url' => $entry['url'] ?? null,
            $nameField => $entry[$nameField] ?? $entry['name'] ?? $entry['title'] ?? null,
            'images' => $entry['images'] ?? null,
        ], fn (mixed $value): bool => $value !== null);
    }
}

<?php

namespace App\GraphQL\Support;

use App\Models\Anime;
use App\Models\Manga;
use App\Models\Profile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Nuwave\Lighthouse\Execution\ResolveInfo;

/**
 * The fields of the community types (`Review`, `ListUpdate`, `Recommendation`, `NewsArticle`, `ForumTopic`...) that read
 * the raw array of a serialized MyAnimeList item, whichever family produced it: a member's own reviews carry the work
 * (`entry`) and not the member, the reviews of a work carry the member (`user`) and not the work, a top of reviews carries
 * both. SDL: `@field(resolver: "App\\GraphQL\\Support\\CommunityFields@date")`.
 */
final class CommunityFields
{
    /** A date the item stores as text (or already as a date), under the snake_case name of the field. */
    public function date(mixed $root, array $args, mixed $context, ResolveInfo $info): ?Carbon
    {
        return self::carbon(data_get($root, Str::snake($info->fieldName)));
    }

    public static function carbon(mixed $value): ?Carbon
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value);
        }
        try {
            return is_string($value) && $value !== '' ? Carbon::parse($value) : null;
        } catch (\Exception) { // MyAnimeList wrote something that is not a date
            return null;
        }
    }

    /** The member in `user`. */
    public function user(array $root): ?Profile
    {
        return CommunityNodes::user($root['user'] ?? null);
    }

    /** The member in `author_username` and `author_url` (news, forum). */
    public function author(array $root): ?Profile
    {
        return CommunityNodes::user(['username' => $root['author_username'] ?? null, 'url' => $root['author_url'] ?? null]);
    }

    /** The episodes seen or the chapters read. */
    public function progress(array $root): ?int
    {
        return $root['episodes_watched'] ?? $root['episodes_seen'] ?? $root['chapters_read'] ?? null;
    }

    /** The episodes or the chapters of the work. */
    public function total(array $root): ?int
    {
        return $root['episodes_total'] ?? $root['chapters_total'] ?? null;
    }

    /** The work in `entry`. */
    public function work(array $root): Anime|Manga|null
    {
        return CommunityNodes::work($root['entry'] ?? null);
    }

    /** The pair of works of a recommendation. */
    public function works(array $root): array
    {
        return array_values(array_filter(array_map(CommunityNodes::work(...), $root['entry'] ?? [])));
    }

    /** The anime in `entry` (the watch page lists animes only). */
    public function anime(array $root): ?Anime
    {
        return CommunityNodes::work($root['entry'] ?? null, 'anime');
    }

    /** @return array<string, int> */
    public function reactions(array $root): ?array
    {
        $reactions = $root['reactions'] ?? null;

        return $reactions === null ? null : [
            'overall' => (int) ($reactions['overall'] ?? 0),
            'nice' => (int) ($reactions['nice'] ?? 0),
            'loveIt' => (int) ($reactions['love_it'] ?? 0),
            'funny' => (int) ($reactions['funny'] ?? 0),
            'confusing' => (int) ($reactions['confusing'] ?? 0),
            'informative' => (int) ($reactions['informative'] ?? 0),
            'wellWritten' => (int) ($reactions['well_written'] ?? 0),
            'creative' => (int) ($reactions['creative'] ?? 0),
        ];
    }

    /** The videos of an anime's new episodes. */
    public function episodes(array $root): array
    {
        return array_map(fn (array $episode): array => [
            'number' => (int) $episode['mal_id'],
            'title' => null,
            'label' => $episode['title'] ?? null,
            'url' => $episode['url'],
            'images' => null,
        ], $root['episodes'] ?? []);
    }
}

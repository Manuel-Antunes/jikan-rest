<?php

namespace App\GraphQL\Types\MyAnimeListUser;

use App\Models\Profile;

/** `GET /users/{username}/statistics`, read from the profile document (`anime_stats`, `manga_stats`). */
final class Statistics
{
    /** ListStatistics field => attribute of the stored statistics */
    private const ANIME = [
        'days' => 'days_watched', 'meanScore' => 'mean_score', 'inProgress' => 'watching', 'completed' => 'completed',
        'onHold' => 'on_hold', 'dropped' => 'dropped', 'planned' => 'plan_to_watch', 'totalEntries' => 'total_entries',
        'progress' => 'episodes_watched', 'repeated' => 'rewatched',
    ];

    private const MANGA = [
        'days' => 'days_read', 'meanScore' => 'mean_score', 'inProgress' => 'reading', 'completed' => 'completed',
        'onHold' => 'on_hold', 'dropped' => 'dropped', 'planned' => 'plan_to_read', 'totalEntries' => 'total_entries',
        'progress' => 'chapters_read', 'repeated' => 'reread', 'volumes' => 'volumes_read',
    ];

    public function __invoke(Profile $root): ?array
    {
        $anime = $root->anime_stats;
        $manga = $root->manga_stats;

        return $anime === null && $manga === null ? null : [
            'anime' => $anime === null ? null : array_map(fn (string $attribute): mixed => $anime[$attribute] ?? null, self::ANIME),
            'manga' => $manga === null ? null : array_map(fn (string $attribute): mixed => $manga[$attribute] ?? null, self::MANGA),
        ];
    }
}

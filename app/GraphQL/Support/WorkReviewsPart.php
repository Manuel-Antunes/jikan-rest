<?php

namespace App\GraphQL\Support;

use App\Enums\MediaReviewsSortEnum;
use App\Models\Anime;
use App\Models\Manga;

/**
 * `reviews(spoilers, preliminary)`: documents `{anime|manga}:{id}:reviews:{page}:{sort}:{spoilers}:{preliminary}`, sorted as
 * MyAnimeList's default (most voted). A review does not carry its work, so each one gets an `entry` (Review.work).
 */
abstract class WorkReviewsPart extends WorkPagedPart
{
    protected function part(): string
    {
        return 'reviews';
    }

    protected function options(array $args): array
    {
        return [
            'sort' => MediaReviewsSortEnum::mostVoted()->value,
            'spoilers' => (bool) ($args['spoilers'] ?? false),
            'preliminary' => (bool) ($args['preliminary'] ?? true),
        ];
    }

    protected function node(array $item, Anime|Manga $work): array
    {
        return $item + self::entry($work);
    }
}

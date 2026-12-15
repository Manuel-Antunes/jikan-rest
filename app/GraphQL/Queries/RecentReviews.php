<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\CommunityList;
use App\Models\CachedDocument;
use Jikan\Helper\Constants;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Reviews\ReviewsRequest;
use Nuwave\Lighthouse\Execution\ResolveInfo;

/**
 * `GET /reviews/{anime|manga}`: `reviews:{type}:mostVoted:{spoilers}:{preliminary}` for the first page (REST asks no other),
 * which is also how REST spells its sort; the next pages add `:{page}`.
 */
final class RecentReviews
{
    /** @param  array{type: string, spoilers: bool, preliminary: bool, first?: ?int, after?: ?string}  $args */
    public function __invoke(mixed $root, array $args, mixed $context, ResolveInfo $info): mixed
    {
        $type = strtolower($args['type']);
        [$spoilers, $preliminary] = [$args['spoilers'], $args['preliminary']];

        return (new CommunityList(
            'reviews',
            fn (int $page): string => CachedDocument::key('reviews', $type, 'mostVoted', $spoilers, $preliminary).($page > 1 ? ":{$page}" : ''),
            fn (int $page): \Closure => fn (MalClient $jikan) => $jikan->getReviews(new ReviewsRequest($type, $page, Constants::REVIEWS_SORT_MOST_VOTED, $spoilers, $preliminary)),
            fn (array $review): array => ['node' => $review],
        ))->connection(['first' => $args['first'] ?? 20] + $args, $info);
    }
}

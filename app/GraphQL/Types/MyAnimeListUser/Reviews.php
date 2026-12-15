<?php

namespace App\GraphQL\Types\MyAnimeListUser;

use App\GraphQL\Support\CommunityList;
use App\Models\CachedDocument;
use App\Models\Profile;
use GraphQL\Executor\Promise\Adapter\SyncPromise;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\User\UserReviewsRequest;
use Nuwave\Lighthouse\Execution\ResolveInfo;

/** `GET /users/{username}/reviews`: `users:{username}:reviews:{page}`. MyAnimeList's items carry the work, not the member: the member is added as `user`. */
final class Reviews
{
    /** @param  array{first: int, after?: ?string}  $args */
    public function __invoke(Profile $root, array $args, mixed $context, ResolveInfo $info): SyncPromise
    {
        $username = (string) $root->username;
        $me = ['username' => $username, 'url' => $root->url, 'images' => $root->images];

        return (new CommunityList(
            'users_reviews',
            fn (int $page): string => CachedDocument::key('users', $username, 'reviews', $page),
            fn (int $page): \Closure => fn (MalClient $jikan) => $jikan->getUserReviews(new UserReviewsRequest(Profile::spelled($username), $page)),
            fn (array $review): array => ['node' => [...$review, 'user' => $review['user'] ?? $me]],
        ))->connection($args, $info);
    }
}

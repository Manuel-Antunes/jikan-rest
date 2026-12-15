<?php

namespace App\GraphQL\Types\MyAnimeListUser;

use App\GraphQL\Support\CommunityList;
use App\Models\CachedDocument;
use App\Models\Profile;
use GraphQL\Executor\Promise\Adapter\SyncPromise;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\User\UserRecommendationsRequest;
use Nuwave\Lighthouse\Execution\ResolveInfo;

/** `GET /users/{username}/recommendations`: `users:{username}:recommendations:{page}`. The member is added as `user` where the item does not name it. */
final class Recommendations
{
    /** @param  array{first: int, after?: ?string}  $args */
    public function __invoke(Profile $root, array $args, mixed $context, ResolveInfo $info): SyncPromise
    {
        $username = (string) $root->username;
        $me = ['username' => $username, 'url' => $root->url, 'images' => $root->images];

        return (new CommunityList(
            'users_recommendations',
            fn (int $page): string => CachedDocument::key('users', $username, 'recommendations', $page),
            fn (int $page): \Closure => fn (MalClient $jikan) => $jikan->getUserRecommendations(new UserRecommendationsRequest(Profile::spelled($username), $page)),
            fn (array $recommendation): array => ['node' => [...$recommendation, 'user' => ($recommendation['user']['username'] ?? '') !== '' ? $recommendation['user'] : $me]],
        ))->connection($args, $info);
    }
}

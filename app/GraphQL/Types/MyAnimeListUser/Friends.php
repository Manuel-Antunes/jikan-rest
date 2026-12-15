<?php

namespace App\GraphQL\Types\MyAnimeListUser;

use App\GraphQL\Support\CommunityFields;
use App\GraphQL\Support\CommunityList;
use App\GraphQL\Support\CommunityNodes;
use App\Models\CachedDocument;
use App\Models\Profile;
use GraphQL\Executor\Promise\Adapter\SyncPromise;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\User\UserFriendsRequest;
use Nuwave\Lighthouse\Execution\ResolveInfo;

/** `GET /users/{username}/friends`: `users:{username}:friends:{page}`. */
final class Friends
{
    /** @param  array{first: int, after?: ?string}  $args */
    public function __invoke(Profile $root, array $args, mixed $context, ResolveInfo $info): SyncPromise
    {
        $username = (string) $root->username;

        return (new CommunityList(
            'users_friends',
            fn (int $page): string => CachedDocument::key('users', $username, 'friends', $page),
            fn (int $page): \Closure => fn (MalClient $jikan) => $jikan->getUserFriends(new UserFriendsRequest(Profile::spelled($username), $page)),
            fn (array $friend): array => [
                'node' => CommunityNodes::user([...$friend['user'], 'last_online' => $friend['last_online'] ?? null]),
                'friendsSince' => CommunityFields::carbon($friend['friends_since'] ?? null),
            ],
        ))->connection($args, $info);
    }
}

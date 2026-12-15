<?php

namespace App\GraphQL\Types\MyAnimeListUser;

use App\GraphQL\Support\ArrayConnection;
use App\GraphQL\Support\CommunityList;
use App\GraphQL\Support\CommunityNodes;
use App\Models\CachedDocument;
use App\Models\Profile;
use GraphQL\Executor\Promise\Adapter\SyncPromise;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\User\UserClubsRequest;
use Nuwave\Lighthouse\Execution\ResolveInfo;

/** `GET /users/{username}/clubs`: `users:{username}:clubs`, all in one document. */
final class Clubs
{
    /** @param  array{first: int, after?: ?string}  $args */
    public function __invoke(Profile $root, array $args, mixed $context, ResolveInfo $info): SyncPromise
    {
        $username = (string) $root->username;

        return (new CommunityList(
            'users_clubs',
            fn (): string => CachedDocument::key('users', $username, 'clubs'),
            fn (): \Closure => fn (MalClient $jikan) => ['results' => $jikan->getUserClubs(new UserClubsRequest(Profile::spelled($username)))],
            fn (array $club): array => ['node' => CommunityNodes::club($club)],
        ))->edges($info)->then(fn (array $edges): array => ArrayConnection::make($edges, $args));
    }
}

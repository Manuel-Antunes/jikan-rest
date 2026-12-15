<?php

namespace App\GraphQL\Types\Club;

use App\GraphQL\Support\CommunityList;
use App\GraphQL\Support\CommunityNodes;
use App\Models\CachedDocument;
use App\Models\Club;
use GraphQL\Executor\Promise\Adapter\SyncPromise;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Club\UserListRequest;
use Nuwave\Lighthouse\Execution\ResolveInfo;

/** `GET /clubs/{id}/members`: `clubs:{id}:members:{page}`. */
final class Members
{
    /** @param  array{first: int, after?: ?string}  $args */
    public function __invoke(Club $root, array $args, mixed $context, ResolveInfo $info): SyncPromise
    {
        $id = (int) $root->mal_id;

        return (new CommunityList(
            'clubs_members',
            fn (int $page): string => CachedDocument::key('clubs', $id, 'members', $page),
            fn (int $page): \Closure => fn (MalClient $jikan) => $jikan->getClubUsers(new UserListRequest($id, $page)),
            fn (array $member): array => ['node' => CommunityNodes::user($member)],
        ))->connection($args, $info);
    }
}

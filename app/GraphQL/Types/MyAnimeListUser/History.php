<?php

namespace App\GraphQL\Types\MyAnimeListUser;

use App\GraphQL\Support\CommunityFields;
use App\GraphQL\Support\CommunityList;
use App\GraphQL\Support\CommunityNodes;
use App\Models\CachedDocument;
use App\Models\Profile;
use GraphQL\Executor\Promise\Adapter\SyncPromise;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\User\UserHistoryRequest;
use Nuwave\Lighthouse\Execution\ResolveInfo;

/** `GET /users/{username}/history`: `users:{username}:history:{anime|manga|}`. */
final class History
{
    /** @param  array{kind?: ?string}  $args */
    public function __invoke(Profile $root, array $args, mixed $context, ResolveInfo $info): SyncPromise
    {
        $username = (string) $root->username;
        $kind = isset($args['kind']) ? strtolower($args['kind']) : null;

        return (new CommunityList(
            'users_history',
            fn (): string => CachedDocument::key('users', $username, 'history', $kind),
            fn (): \Closure => fn (MalClient $jikan) => ['history' => $jikan->getUserHistory(new UserHistoryRequest(Profile::spelled($username), $kind))],
            fn (array $entry): array => [
                'work' => CommunityNodes::work($entry['entry']),
                'increment' => (int) $entry['increment'],
                'date' => CommunityFields::carbon($entry['date']),
            ],
            items: 'history',
        ))->edges($info);
    }
}

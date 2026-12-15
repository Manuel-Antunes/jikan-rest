<?php

namespace App\GraphQL\Support;

use App\Models\CachedDocument;
use App\Models\Profile;
use GraphQL\Executor\Promise\Adapter\SyncPromise;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\User\UserAnimeListRequest;
use Jikan\Request\User\UserMangaListRequest;
use Nuwave\Lighthouse\Execution\ResolveInfo;

/**
 * `animeList` and `mangaList` of a member (`GET /users/{username}/animelist`): `users:{username}:{anime|manga}list:{sha1 of
 * the MyAnimeList path}`, which is how REST keys it, 300 entries a page. The edge carries what the member recorded.
 */
abstract class UserListField
{
    /** The status of a list, as MyAnimeList numbers it. */
    private const CODES = [
        'anime' => ['WATCHING' => 1, 'COMPLETED' => 2, 'ON_HOLD' => 3, 'DROPPED' => 4, 'PLAN_TO_WATCH' => 6],
        'manga' => ['READING' => 1, 'COMPLETED' => 2, 'ON_HOLD' => 3, 'DROPPED' => 4, 'PLAN_TO_READ' => 6],
    ];

    private const ALL = 7;

    private const PAGE_SIZE = 300;

    private const LABELS = [
        'anime' => [1 => 'Watching', 2 => 'Completed', 3 => 'On-Hold', 4 => 'Dropped', 6 => 'Plan to Watch'],
        'manga' => [1 => 'Reading', 2 => 'Completed', 3 => 'On-Hold', 4 => 'Dropped', 6 => 'Plan to Read'],
    ];

    /** @return 'anime'|'manga' */
    abstract protected function kind(): string;

    /** @param  array{status?: ?string, first: int, after?: ?string}  $args */
    public function __invoke(Profile $root, array $args, mixed $context, ResolveInfo $info): SyncPromise
    {
        $kind = $this->kind();
        $username = (string) $root->username;
        $status = isset($args['status']) ? self::CODES[$kind][$args['status']] : self::ALL;
        $request = fn (int $page, string $name): UserAnimeListRequest|UserMangaListRequest => $kind === 'anime'
            ? new UserAnimeListRequest($name, $page, $status)
            : new UserMangaListRequest($name, $page, $status);

        return (new CommunityList(
            "users_{$kind}list",
            fn (int $page): string => CachedDocument::key('users', $username, "{$kind}list", sha1($request($page, $username)->getPath())),
            fn (int $page): \Closure => fn (MalClient $jikan) => [$kind => $kind === 'anime'
                ? $jikan->getUserAnimeList($request($page, Profile::spelled($username)))
                : $jikan->getUserMangaList($request($page, Profile::spelled($username)))],
            fn (array $item): array => $kind === 'anime' ? $this->animeEdge($item) : $this->mangaEdge($item),
            items: $kind,
            pageSize: self::PAGE_SIZE,
        ))->connection($args, $info);
    }

    private function animeEdge(array $item): array
    {
        return [
            'node' => CommunityNodes::work($item, 'anime'),
            'status' => self::LABELS['anime'][$item['watching_status']] ?? null,
            ...$this->recorded($item, 'watched_episodes', 'episodesWatched', 'is_rewatching', 'isRewatching', 'watch_start_date', 'watch_end_date'),
        ];
    }

    private function mangaEdge(array $item): array
    {
        return [
            'node' => CommunityNodes::work($item, 'manga'),
            'status' => self::LABELS['manga'][$item['reading_status']] ?? null,
            'volumesRead' => $item['read_volumes'] ?? null,
            ...$this->recorded($item, 'read_chapters', 'chaptersRead', 'is_rereading', 'isRereading', 'read_start_date', 'read_end_date'),
        ];
    }

    /** @return array<string, mixed> */
    private function recorded(array $item, string $progress, string $progressField, string $repeat, string $repeatField, string $start, string $end): array
    {
        return [
            'score' => ($item['score'] ?? 0) > 0 ? (int) $item['score'] : null, // MyAnimeList writes 0 for no score
            $progressField => $item[$progress] ?? null,
            $repeatField => $item[$repeat] ?? null,
            'startDate' => CommunityFields::carbon($item[$start] ?? null),
            'finishDate' => CommunityFields::carbon($item[$end] ?? null),
            'tags' => array_values(array_filter(array_map('trim', explode(',', (string) ($item['tags'] ?? ''))), fn (string $tag): bool => $tag !== '')),
        ];
    }
}

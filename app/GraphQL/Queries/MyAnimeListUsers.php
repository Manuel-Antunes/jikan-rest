<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\Feed;
use App\Models\Profile;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Search\UserSearchRequest;

/** `GET /users`: MyAnimeList's member search, `users:search:{sha1 of the filters}:{page}` in the feeds (24 members a page). */
final class MyAnimeListUsers
{
    /** The members MyAnimeList lists in a page: a window of that size is one page of the feed. */
    private const PAGE_SIZE = 24;

    private const GENDERS = ['ANY' => -1, 'MALE' => 1, 'FEMALE' => 2, 'NONBINARY' => 3];

    /** @param  array{query?: ?string, gender?: ?string, location?: ?string, minAge?: ?int, maxAge?: ?int, first?: ?int, after?: ?string}  $args */
    public function __invoke(mixed $root, array $args): array
    {
        $text = mb_strtolower(preg_replace('/\s+/', ' ', trim($args['query'] ?? '')));
        $gender = isset($args['gender']) ? self::GENDERS[$args['gender']] : null;
        $filters = [$text, $gender, $args['location'] ?? null, $args['minAge'] ?? null, $args['maxAge'] ?? null];

        $feed = Feed::of(
            Profile::class,
            'users:search:'.sha1(json_encode($filters)),
            // MyAnimeList refuses a text of one or two letters
            in_array(mb_strlen($text), [1, 2], true) ? null : fn (MalClient $jikan, int $page) => $jikan->getUserSearch(
                (new UserSearchRequest($text, $page))
                    ->setGender($gender)->setLocation($args['location'] ?? null)->setMinAge($args['minAge'] ?? null)->setMaxAge($args['maxAge'] ?? null)
            ),
            pageSize: self::PAGE_SIZE,
        );

        // without MyAnimeList: the members we have whose name starts with the text; a summary cannot be told apart by the other filters
        $onlyText = $gender === null && ($args['location'] ?? '') === '' && ! isset($args['minAge']) && ! isset($args['maxAge']);

        return $feed->connection(['first' => self::PAGE_SIZE] + $args, fn (int $offset, int $limit): Collection => $onlyText
            ? Profile::query()->where('username', 'like', "{$text}%")->orderBy('username')->skip($offset)->take($limit)->get()
            : collect());
    }
}

<?php

namespace App\GraphQL\Queries;

use App\Enums\ClubCategoryEnum;
use App\Enums\ClubOrderByEnum;
use App\Enums\ClubTypeEnum;
use App\GraphQL\Support\ArrayConnection;
use App\Models\Club;
use GraphQL\Error\UserError;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * `GET /clubs`, with the semantics of SearchRequestHandler: MyAnimeList has no club search the parser reads, so this is
 * the local catalog. A text (without a letter) goes to the search engine, anything else lists the collection.
 */
final class Clubs
{
    public const DEFAULT_FIRST = 25;

    /** @param  array{query?: ?string, type?: ?string, category?: ?string, orderBy?: ?string, sort?: ?string, letter?: ?string, first?: ?int, after?: ?string}  $args */
    public function __invoke(mixed $root, array $args): array
    {
        $text = trim($args['query'] ?? '');
        if (preg_match('/[\n\r\t\0]|\\\\n|%0A/', $text)) {
            throw new UserError('The query cannot contain any of the following characters: \n, \r, \t, \0, %0A');
        }
        $orderBy = isset($args['orderBy']) ? ClubOrderByEnum::make(strtolower($args['orderBy']))->label : null;
        $params = collect([
            'order_by' => $orderBy,
            'sort' => $orderBy === null ? null : strtolower($args['sort'] ?? 'asc'),
            'letter' => $args['letter'] ?? null,
            'category' => isset($args['category']) ? ClubCategoryEnum::make(strtolower($args['category'])) : null,
            'type' => isset($args['type']) ? ClubTypeEnum::make(strtolower($args['type'])) : null,
        ])->filter(fn (mixed $value): bool => $value !== null && $value !== '');

        $page = $text !== '' && ! $params->has('letter')
            ? function (int $perPage, int $page) use ($text, $params): LengthAwarePaginator {
                $search = Club::search($text)->query(fn ($query) => $query->filter($params->except(['order_by', 'sort'])));
                if ($params->has('order_by')) {
                    $search->orderBy($params->get('order_by'), $params->get('sort'));
                }

                return $search->paginate($perPage, 'page', $page);
            }
        : function (int $perPage, int $page) use ($params): LengthAwarePaginator {
            $query = Club::query()->filter($params);

            return ($params->has('order_by') ? $query : $query->orderBy('mal_id'))->paginate($perPage, ['*'], 'page', $page);
        };

        return $this->window($page, $args['first'] ?? self::DEFAULT_FIRST, ArrayConnection::offset($args['after'] ?? null));
    }

    /** @param  \Closure(int, int): LengthAwarePaginator  $page  `$perPage`, `$page` */
    private function window(\Closure $page, int $first, int $offset): array
    {
        // the offset is not always a multiple of `first` (the client may change it between pages): then the window spans two pages
        $number = intdiv($offset, $first) + 1;
        $skip = $offset % $first;
        $paginator = $page($first, $number);
        $clubs = $paginator->items();
        $hasMore = $paginator->hasMorePages();
        if ($skip > 0 && $hasMore) {
            $next = $page($first, $number + 1);
            $clubs = [...$clubs, ...$next->items()];
            $hasMore = $next->hasMorePages();
        }

        return ArrayConnection::window(array_slice($clubs, $skip, $first), $offset, $hasMore || $skip + $first < count($clubs), $paginator->total());
    }
}

<?php

namespace App\GraphQL\Support;

use App\Models\Character;
use App\Models\Person;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Search\CharacterSearchRequest;
use Jikan\Request\Search\PersonSearchRequest;
use Jikan\Request\Top\TopCharactersRequest;
use Jikan\Request\Top\TopPeopleRequest;

/**
 * The lists of characters and people: the top and the search of MyAnimeList as feeds, and the local catalog as the
 * fallback and as the source of the sorted listing, with the semantics of `GET /characters` and `GET /people`.
 */
final class PeopleFeed
{
    /** The local column of each `orderBy` (the REST `order_by` labels). */
    private const COLUMNS = ['MAL_ID' => 'mal_id', 'NAME' => 'name', 'FAVORITES' => 'member_favorites', 'BIRTHDAY' => 'birthday'];

    /**
     * @param  class-string<Character|Person>  $model
     * @param  array{first?: ?int, after?: ?string}  $args
     */
    public static function top(string $model, array $args): array
    {
        $feed = $model === Character::class
            ? Feed::of($model, 'character:top', fn (MalClient $jikan, int $page) => $jikan->getTopCharacters(new TopCharactersRequest($page)))
            : Feed::of($model, 'person:top', fn (MalClient $jikan, int $page) => $jikan->getTopPeople(new TopPeopleRequest($page)));

        // without MyAnimeList: the most favorited we have (mal_id breaks ties so the pages do not overlap)
        return $feed->connection($args, fn (int $offset, int $limit) => $model::query()->top()->orderBy('mal_id')->skip($offset)->take($limit)->get());
    }

    /**
     * `characters`/`people`: MyAnimeList's search answers a text or a letter; a sort, or no search at all, is the local catalog.
     *
     * @param  class-string<Character|Person>  $model
     * @param  array{query?: ?string, letter?: ?string, orderBy?: ?string, sort?: ?string, first?: ?int, after?: ?string}  $args
     */
    public static function list(string $model, array $args): array
    {
        $query = trim((string) ($args['query'] ?? ''));
        $letter = isset($args['letter']) ? mb_strtoupper($args['letter']) : null;
        $local = fn (int $offset, int $limit): Collection => self::local($model, $query, $letter, $args['orderBy'] ?? null, $args['sort'] ?? null, $offset, $limit);

        $feed = isset($args['orderBy']) || isset($args['sort']) || ($query === '' && $letter === null)
            ? Feed::of($model, 'local', null)
            : self::search($model, $query, $letter);

        return $feed->connection($args, $local);
    }

    /** @param  class-string<Character|Person>  $model */
    private static function search(string $model, string $query, ?string $letter): Feed
    {
        $kind = $model === Character::class ? 'character' : 'person';
        $request = function (MalClient $jikan, int $page, string $query) use ($model, $letter) {
            $search = $model === Character::class ? new CharacterSearchRequest($query, $page) : new PersonSearchRequest($query, $page);
            $letter === null || $search->setStartsWithChar($letter);

            return $model === Character::class ? $jikan->getCharacterSearch($search) : $jikan->getPersonSearch($search);
        };

        // a letter (never with a text: the argument prohibits it, as REST does) is a page of its own on MyAnimeList
        return $letter === null
            ? Feed::search($model, $kind, $query, $request)
            : Feed::of($model, "{$kind}:letter:{$letter}", fn (MalClient $jikan, int $page) => $request($jikan, $page, ''));
    }

    /**
     * The local catalog as REST lists it: a letter or no text is a listing (a letter wins over the text), a text is a search in the
     * engine; the order is `orderBy` (`sort` alone means by `mal_id`), ascending unless said otherwise.
     *
     * @param  class-string<Character|Person>  $model
     */
    private static function local(string $model, string $query, ?string $letter, ?string $orderBy, ?string $sort, int $offset, int $limit): Collection
    {
        $column = self::COLUMNS[$orderBy ?? 'MAL_ID'];
        $direction = strtolower($sort ?? 'asc');

        if ($query !== '' && $letter === null) {
            $search = $model::search($query);
            if ($orderBy !== null || $sort !== null) {
                $search->orderBy($column, $direction);
            }

            return $search->take($offset + $limit)->get()->slice($offset)->values();
        }

        $builder = $model::query();
        if ($letter !== null) {
            (new $model)->filterByLetter($builder, $letter);
        }

        $builder->orderBy($column, $direction);
        $column === 'mal_id' || $builder->orderBy('mal_id'); // the tie-break keeps the pages from overlapping

        return $builder->skip($offset)->take($limit)->get();
    }
}

<?php

namespace App\GraphQL\Support;

use App\Models\Magazine;
use App\Models\Producers;
use Illuminate\Support\Collection;

/**
 * `companies` and `magazines`, as `GET /producers` and `GET /magazines` list them: MyAnimeList's list when no argument
 * needs the local catalog, the local catalog (the REST semantics: `letter` lists, a text searches, `orderBy` sorts)
 * when one does. MyAnimeList has no way to search, sort or filter by letter those lists.
 */
abstract class CatalogListing
{
    /** @return class-string<Producers|Magazine> */
    abstract protected function model(): string;

    /** @return Feed<*> MyAnimeList's list */
    abstract protected function feed(): Feed;

    /** @param  array{query?: ?string, orderBy?: ?string, sort?: ?string, letter?: ?string, first?: ?int, after?: ?string}  $args */
    public function __invoke(mixed $root, array $args): array
    {
        $local = trim((string) ($args['query'] ?? '')) !== '' || ($args['letter'] ?? '') !== '' || isset($args['orderBy']) || isset($args['sort']);
        $feed = $local ? Feed::of($this->model(), 'local', null) : $this->feed();

        return $feed->connection($args, fn (int $offset, int $limit): Collection => $this->local($args, $offset, $limit));
    }

    /** @return Collection<int, mixed> */
    private function local(array $args, int $offset, int $limit): Collection
    {
        $model = $this->model();
        $text = trim((string) ($args['query'] ?? ''));
        $letter = (string) ($args['letter'] ?? '');
        $orderBy = isset($args['orderBy']) ? strtolower($args['orderBy']) : null;
        $direction = strtolower($args['sort'] ?? 'asc');

        // as in REST, a letter wins over the text
        if ($text !== '' && $letter === '') {
            $search = $model::search($text);
            if ($orderBy !== null) {
                $search->orderBy($orderBy, $direction);
            }

            return $search->take($offset + $limit)->get()->slice($offset)->values();
        }

        return $model::query()
            ->filter(collect($letter === '' ? [] : ['letter' => $letter]))
            ->orderBy($orderBy ?? 'mal_id', $direction)
            ->skip($offset)->take($limit)
            ->get();
    }
}

<?php

namespace App\Concerns;

use Laravel\Scout\Builder;
use Laravel\Scout\Searchable;

trait JikanSearchable
{
    use JikanSearchHelpers;
    use Searchable;

    public function searchableAs(): string
    {
        return strtolower($this->table).'_index'.(app()->environment('testing') ? '_testing' : '');
    }

    public function getScoutKey(): mixed
    {
        return $this->mal_id;
    }

    public function getScoutKeyName(): mixed
    {
        return 'mal_id';
    }

    /**
     * The Typesense search parameters that are specific to this model.
     */
    public function typesenseSearchParameters(): array
    {
        $settings = config('scout.typesense.model-settings.'.static::class.'.search-parameters', []);

        $parameters = [];

        foreach (['query_by', 'query_by_weights', 'sort_by'] as $key) {
            if (! empty($settings[$key])) {
                $parameters[$key] = $settings[$key];
            }
        }

        if (! isset($parameters['sort_by'])) {
            $parameters['sort_by'] = '_text_match:desc';
        }

        return $parameters;
    }

    /**
     * The MongoDB query builder does not support whereIntegerInRaw. The ids are
     * always cast to integers here because mal_id is stored as a string in the
     * index, while the MongoDB documents use integer ids.
     */
    public function queryScoutModelsByIds(Builder $builder, array $ids): \Illuminate\Database\Eloquent\Builder
    {
        $query = static::usesSoftDelete()
            ? $this->withTrashed()
            : $this->newQuery();

        if ($builder->queryCallback) {
            call_user_func($builder->queryCallback, $query);
        }

        return $query->whereIn(
            $this->getScoutKeyName(),
            array_map(fn ($id) => (int) $id, $ids)
        );
    }
}

<?php

namespace App\Services\Search;

use Laravel\Scout\Builder;
use Laravel\Scout\Contracts\PaginatesEloquentModelsUsingDatabase;
use Laravel\Scout\Engines\Engine;
use MongoDB\Laravel\Eloquent\Builder as MongoBuilder;

/**
 * A Scout engine that searches the model's own MongoDB collection with a `$text` query, the way Scout's
 * DatabaseEngine does for SQL: nothing is indexed (the collection's text index is the index), and the Eloquent query
 * is built here from the Scout builder (orders, wheres, the `query()` callback).
 */
final class MongoTextEngine extends Engine implements PaginatesEloquentModelsUsingDatabase
{
    public function update($models): void {}

    public function delete($models): void {}

    public function flush($model): void {}

    public function createIndex($name, array $options = []): void {}

    public function deleteIndex($name): void {}

    public function search(Builder $builder)
    {
        $models = $this->buildSearchQuery($builder)->get();

        return ['results' => $models, 'total' => $models->count()];
    }

    public function paginate(Builder $builder, $perPage, $page)
    {
        return $this->paginateUsingDatabase($builder, $perPage, 'page', $page);
    }

    public function paginateUsingDatabase(Builder $builder, $perPage, $pageName, $page)
    {
        return $this->buildSearchQuery($builder)->paginate($perPage, ['*'], $pageName, $page);
    }

    public function simplePaginateUsingDatabase(Builder $builder, $perPage, $pageName, $page)
    {
        return $this->buildSearchQuery($builder)->simplePaginate($perPage, ['*'], $pageName, $page);
    }

    public function mapIds($results)
    {
        return collect($results['results']->modelKeys());
    }

    public function map(Builder $builder, $results, $model)
    {
        return $results['results'];
    }

    public function lazyMap(Builder $builder, $results, $model)
    {
        return $results['results']->lazy();
    }

    public function getTotalCount($results)
    {
        return $results['total'];
    }

    /**
     * Order of the sort: the explicit orders first, then the ones the `query()` callback adds, and the text score last,
     * so an `order_by` wins over relevance and relevance breaks its ties. A blank query lists the collection.
     */
    private function buildSearchQuery(Builder $builder): MongoBuilder
    {
        /** @var MongoBuilder $query */
        $query = $builder->model->newQuery();

        foreach ($builder->orders as $order) {
            $query->orderBy($order['column'], $order['direction']);
        }

        foreach ($builder->wheres as $where) {
            $query->where($where['field'], $where['operator'], $where['value']);
        }
        foreach ($builder->whereIns as $field => $values) {
            $query->whereIn($field, $values);
        }
        foreach ($builder->whereNotIns as $field => $values) {
            $query->whereNotIn($field, $values);
        }

        if ($builder->queryCallback) {
            call_user_func($builder->queryCallback, $query);
        }

        if (filled($builder->query)) {
            $query->whereRaw(['$text' => ['$search' => $builder->query]])
                ->orderBy('textMatchScore', ['$meta' => 'textScore']);
        }

        return $query->when($builder->limit, fn ($query, $limit) => $query->take($limit));
    }
}

<?php
namespace App\Mixins;

use Illuminate\Container\Container;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Laravel\Scout\Contracts\PaginatesEloquentModels;

/** @mixin \Laravel\Scout\Builder */
class ScoutBuilderMixin
{
    /**
     * Specialised pagination. It retrieves all results from the search engine in chunks, loads them in memory
     * then paginates on the database results.
     * @noinspection PhpUnused
     */
    public function jikanPaginate(): \Closure
    {
        return function (int|null $perPage = null, string $pageName = 'page', int|null $page = null) {
            /** @var \Laravel\Scout\Builder $this */
            $engine = $this->engine();
            if ($engine instanceof PaginatesEloquentModels) {
                return $engine->paginate($this, $perPage, $page)->appends('query', $this->query);
            }

            $page = $page ?: Paginator::resolveCurrentPage($pageName);

            $perPage = $perPage ?: $this->model->getPerPage();

            // Paginate in the database instead of the search engine. Typesense
            // returns at most 250 hits per page, so the remaining hits have to be
            // fetched in chunks and merged into a single result set.
            $searchEngineResultChunkSize = 250;
            $rawResults = $engine->paginate($this, $searchEngineResultChunkSize, 1);
            $found = $engine->getTotalCount($rawResults);
            $hits = $rawResults['hits'] ?? [];

            $additionalPages = (int) ceil($found / $searchEngineResultChunkSize);
            for ($additionalPage = 2; $additionalPage <= $additionalPages; $additionalPage++) {
                $temp = $engine->paginate($this, $searchEngineResultChunkSize, $additionalPage);
                $hits = array_merge($hits, $temp['hits'] ?? []);
            }

            $rawResults['hits'] = $hits;
            $rawResults['found'] = $found;
            $rawResults = $this->applyAfterRawSearchCallback($rawResults) ?: $rawResults;

            // Notice forPage call here. We use that to only get the records for the current page from db.
            $results = $this->model->newCollection($engine->map(
                $this, $rawResults, $this->model
            )->forPage($page, $perPage)->values()->all());

            return Container::getInstance()->makeWith(LengthAwarePaginator::class, [
                'items' => $results,
                'total' => $this->getTotalCount($rawResults),
                'perPage' => $perPage,
                'currentPage' => $page,
                'options' => [
                    'path' => Paginator::resolveCurrentPath(),
                    'pageName' => $pageName,
                ],
            ])->appends('query', $this->query);
        };
    }
}

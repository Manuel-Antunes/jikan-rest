<?php

namespace App\Services\Search;

use App\Contracts\SearchAnalyticsService;
use App\Support\JikanConfig;
use Illuminate\Container\Container;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Str;
use Laravel\Scout\Builder;
use Laravel\Scout\Contracts\PaginatesEloquentModelsUsingDatabase;
use Laravel\Scout\Engines\TypesenseEngine;
use Laravel\Scout\Exceptions\NotSupportedException;
use Typesense\Client as Typesense;

/**
 * Scout's Typesense engine with this API's relevance tuning and search analytics, and a pagination that asks
 * Typesense for the requested page only (`found` is the total).
 *
 * The `query()` callback (the REST filters) runs on the Mongo documents, which Typesense knows nothing about. The
 * simple conditions on fields that are indexed (`filterable` in config/scout.php) are handed to Typesense as
 * `filter_by`, which makes its page and total exact. When other conditions remain, the hits (at most
 * `max_total_results`) are filtered in the database and paged here instead, so totals and page boundaries stay right.
 */
class JikanTypesenseEngine extends TypesenseEngine implements PaginatesEloquentModelsUsingDatabase
{
    public function __construct(
        Typesense $typesense,
        int $maxTotalResults,
        array $config,
        private readonly JikanConfig $jikanConfig,
        private readonly SearchAnalyticsService $searchAnalyticsService,
    ) {
        parent::__construct($typesense, $maxTotalResults, $config);
    }

    public function paginateUsingDatabase(Builder $builder, $perPage, $pageName, $page)
    {
        $page = $page ?: Paginator::resolveCurrentPage($pageName);
        $perPage = $perPage ?: $builder->model->getPerPage();

        [$search, $remainder] = $this->pushDownFilters($builder);

        if ($remainder) {
            $results = $this->search($search->take($this->maxTotalResults));
            $this->recordSearch($builder, (int) $results['out_of'], $results);
            // only the ids of the hits are filtered by the database, the models are loaded for the page alone
            $kept = array_flip($builder->model->queryScoutModelsByIds($builder, $this->mapIds($results)->all())->pluck('mal_id')->all());
            $hits = collect($results['hits'])->filter(fn ($hit) => isset($kept[(int) $hit['document']['id']]))->values();
            $total = $hits->count();
            $pageHits = $hits->forPage($page, $perPage)->values()->all();
            $items = $this->map($builder, ['found' => count($pageHits), 'hits' => $pageHits], $builder->model);
        } else {
            $results = $this->paginate($search, $perPage, $page);
            $this->recordSearch($builder, $total = $this->getTotalCount($results), $results);
            $items = $this->map($builder, $results, $builder->model);
        }

        return Container::getInstance()->makeWith(LengthAwarePaginator::class, [
            'items' => $builder->model->newCollection($items->all()),
            'total' => $total,
            'perPage' => $perPage,
            'currentPage' => $page,
            'options' => ['path' => Paginator::resolveCurrentPath(), 'pageName' => $pageName],
        ]);
    }

    public function simplePaginateUsingDatabase(Builder $builder, $perPage, $pageName, $page)
    {
        throw new NotSupportedException('The Typesense engine only supports length aware pagination.');
    }

    public function buildSearchParameters(Builder $builder, int $page, ?int $perPage): array
    {
        // the orders are put in front of the text match below, not appended behind the model's default sort
        $unordered = clone $builder;
        $unordered->orders = [];
        $parameters = parent::buildSearchParameters($unordered, $page, $perPage);

        $buckets = $this->jikanConfig->textMatchBuckets();
        $parameters = [
            ...$parameters,
            'exhaustive_search' => $this->jikanConfig->exhaustiveSearch(),
            'search_cutoff_ms' => $this->jikanConfig->searchCutOffMs(),
            'drop_tokens_threshold' => $this->jikanConfig->dropTokensThreshold(),
            'typo_tokens_threshold' => $this->jikanConfig->typoTokensThreshold(),
            'enable_highlight_v1' => 'false',
            'infix' => 'fallback',
            'sort_by' => preg_replace('/buckets:\d+/', "buckets:{$buckets}", $parameters['sort_by']),
        ];

        $tieBreak = Str::endsWith($parameters['sort_by'], ',mal_id:asc');
        if ($builder->orders) {
            $sort = collect($builder->orders)
                ->map(fn (array $order) => $this->sortField($order['column']).':'.$order['direction'])
                ->push("_text_match(buckets:{$buckets}):desc");
            // Typesense takes three sort fields: a single order still has room for the fixed tie-break
            if ($tieBreak && $sort->count() < 3 && ! $sort->contains(fn (string $field) => Str::startsWith($field, 'mal_id:'))) {
                $sort->push('mal_id:asc');
            }
            $parameters['sort_by'] = $sort->implode(',');
        }

        return $this->adaptToShortQueries($builder, $parameters, $buckets, $tieBreak);
    }

    /** The REST `order_by` labels that are named differently in the index. */
    private function sortField(string $field): string
    {
        return match ($field) {
            'aired.from', 'published.from' => 'start_date',
            'aired.to', 'published.to' => 'end_date',
            default => $field,
        };
    }

    /** @param  bool  $tieBreak  whether the model's order ends with `mal_id`, so equal hits keep one order across pages */
    private function adaptToShortQueries(Builder $builder, array $parameters, int $buckets, bool $tieBreak): array
    {
        if (strlen($builder->query) > 3) {
            return $parameters;
        }

        $parameters = [
            ...$parameters,
            'num_typos' => 0,
            'typo_tokens_threshold' => 0,
            'drop_tokens_threshold' => 0,
            'exhaustive_search' => 'false',
            'infix' => 'off',
            'prioritize_token_position' => 'true',
        ];

        if (Str::startsWith($parameters['sort_by'], '_text_match')) {
            $titleAttribute = config('scout.typesense.model-settings.'.get_class($builder->model).'.search-parameters.title_attribute', 'title');
            $parameters['sort_by'] = '_text_match:desc,'.$titleAttribute.':asc'.($tieBreak ? ',mal_id:asc' : '');

            return $parameters;
        }

        // the text match goes first, then the requested order
        $parts = collect(explode(',', Str::replace("(buckets:{$buckets})", '', $parameters['sort_by'])));
        $textMatch = $parts->first(fn (string $part) => Str::startsWith($part, '_text_match'));
        $parameters['sort_by'] = $parts->reject(fn (string $part) => $part === $textMatch)->prepend($textMatch)->implode(',');

        return $parameters;
    }

    /**
     * Splits the conditions the `query()` callback adds to the model's query: the plain comparisons on indexed
     * fields become Typesense filters of the returned search, the other ones are what the database still has to do.
     *
     * @return array{0: Builder, 1: bool} the search to run in Typesense, and whether conditions remain for the database
     */
    private function pushDownFilters(Builder $builder): array
    {
        if (! $builder->queryCallback) {
            return [clone $builder, false];
        }

        $probe = $builder->model->newQuery();
        call_user_func($builder->queryCallback, $probe);
        $filterable = config('scout.typesense.model-settings.'.get_class($builder->model).'.filterable', []);

        $search = clone $builder;
        $remainder = false;
        foreach ($probe->getQuery()->wheres as $where) {
            if (($where['type'] ?? null) === 'Basic' && $where['boolean'] === 'and' && in_array($where['column'], $filterable, true)
                && in_array($where['operator'], ['=', '<', '<=', '>', '>='], true) && is_scalar($where['value'])) {
                $search->where($where['column'], $where['operator'], $where['value']);
            } else {
                $remainder = true;
            }
        }

        return [$search, $remainder];
    }

    private function recordSearch(Builder $builder, int $found, array $results): void
    {
        $this->searchAnalyticsService->logSearch(
            $builder->query,
            $found,
            collect($results['hits'] ?? [])->pluck('document')->values(),
            $results['request_params']['collection_name'] ?? $builder->model->searchableAs()
        );
    }
}

<?php

namespace App\Services;

use App\Contracts\Repository;
use App\Contracts\SearchAnalyticsService;
use App\Support\JikanConfig;
use Illuminate\Support\Str;
use Typesense\Exception\TypesenseError;

final class SearchEngineSearchService extends SearchServiceBase
{
    public function __construct(
        Repository $repository,
        private readonly JikanConfig $jikanConfig,
        private readonly SearchAnalyticsService $searchAnalyticsService
    ) {
        parent::__construct($repository);
    }

    public function search(string $searchTerms, ?string $orderByFields = null, bool $sortDirectionDescending = false): \Laravel\Scout\Builder
    {
        $model = $this->repository->createEntity();

        try {
            return $this->repository
                ->search($searchTerms)
                ->options($this->buildSearchOptions($model, $searchTerms, $orderByFields, $sortDirectionDescending))
                ->withRawResults(fn (array $results) => $this->recordSearchTelemetry($searchTerms, $results))
                ->query(function (\Illuminate\Database\Eloquent\Builder $query) {
                    return $query->filter($this->filterParameters);
                });
        } catch (TypesenseError $e) {
            // Graceful degradation: return empty results instead of 500 when Typesense is down
            return $this->repository->search($searchTerms)->whereRaw('1=0');
        } catch (\Exception $e) {
            // Re-throw non-Typesense errors
            throw $e;
        }
    }

    private function buildSearchOptions(mixed $model, string $query, ?string $orderByField, bool $sortDirectionDescending): array
    {
        $sortBy = (string) config(
            'scout.typesense.model-settings.' . get_class($model) . '.search-parameters.sort_by',
            '_text_match:desc'
        );

        $sortBy = preg_replace(
            '/buckets:\\d+/',
            'buckets:' . $this->jikanConfig->textMatchBuckets(),
            $sortBy
        );

        $options = [
            'exhaustive_search' => $this->jikanConfig->exhaustiveSearch(),
            'search_cutoff_ms' => $this->jikanConfig->searchCutOffMs(),
            'drop_tokens_threshold' => $this->jikanConfig->dropTokensThreshold(),
            'typo_tokens_threshold' => $this->jikanConfig->typoTokensThreshold(),
            'enable_highlight_v1' => 'false',
            'infix' => 'fallback',
            'sort_by' => $sortBy,
        ];

        if (!is_null($orderByField)) {
            $orderByField = $this->mapOrderByField($orderByField);
            $options['sort_by'] = $orderByField . ':' . ($sortDirectionDescending ? 'desc' : 'asc')
                . ',_text_match(buckets:' . $this->jikanConfig->textMatchBuckets() . '):desc';
        } elseif ($sortDirectionDescending && Str::contains($options['sort_by'], 'asc')) {
            $options['sort_by'] = Str::replace('asc', 'desc', $options['sort_by']);
        }

        return $this->adaptToShortQueries($query, $this->titleAttribute($model), $options);
    }

    private function mapOrderByField(string $orderByField): string
    {
        return match ($orderByField) {
            'aired.from', 'published.from' => 'start_date',
            'aired.to', 'published.to' => 'end_date',
            default => $orderByField,
        };
    }

    private function titleAttribute(mixed $model): string
    {
        return config(
            'scout.typesense.model-settings.' . get_class($model) . '.search-parameters.title_attribute',
            'title'
        );
    }

    private function adaptToShortQueries(string $query, string $titleAttribute, array $options): array
    {
        if (strlen($query) > 3) {
            return $options;
        }

        $options['num_typos'] = 0;
        $options['typo_tokens_threshold'] = 0;
        $options['drop_tokens_threshold'] = 0;
        $options['exhaustive_search'] = 'false';
        $options['infix'] = 'off';
        $options['prioritize_token_position'] = 'true';

        if (Str::startsWith($options['sort_by'], '_text_match')) {
            $options['sort_by'] = '_text_match:desc,' . $titleAttribute . ':asc';

            return $options;
        }

        $options['sort_by'] = Str::replace('(buckets:' . $this->jikanConfig->textMatchBuckets() . ')', '', $options['sort_by']);
        $parts = collect(explode(',', $options['sort_by']));
        $parts = $parts->prepend($parts->pop());
        $options['sort_by'] = $parts->implode(',');

        return $options;
    }

    private function recordSearchTelemetry(string $query, array $response): void
    {
        $hits = collect($response['hits'] ?? []);
        $model = $this->repository->createEntity();

        $this->searchAnalyticsService->logSearch(
            $query,
            (int) ($response['found'] ?? 0),
            $hits->pluck('document')->values(),
            $response['request_params']['collection_name'] ?? $model->searchableAs()
        );
    }
}
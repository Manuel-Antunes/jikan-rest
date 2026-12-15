<?php

namespace App\Console\Commands;

use App\Models\Profile;
use App\Models\SearchMetric;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Typesense\Client as Typesense;

/**
 * Whether the Typesense collections still match config/scout.php and the database: a field the config declares and the
 * collection lacks (or has with another type) only arrives with `scout:flush` + a re-import, since an import never
 * changes an existing collection's schema; a count that differs from the database means saves that never got indexed.
 * Adapted from jikan-rest#633, which checks only its own new field.
 */
class SearchDoctor extends Command
{
    protected $signature = 'search:doctor {--json : Print the rows as JSON}';

    protected $description = 'Check the Typesense collections against config/scout.php and the stored documents';

    public function handle(): int
    {
        if (config('scout.driver') !== 'typesense') {
            $this->info('SCOUT_DRIVER is '.config('scout.driver').': search runs on MongoDB, there is no Typesense to check.');

            return self::SUCCESS;
        }

        $typesense = new Typesense(config('scout.typesense.client-settings'));
        try {
            $typesense->health->retrieve();
        } catch (\Throwable $e) {
            $this->error('Typesense is not reachable: '.$e->getMessage());

            return self::FAILURE;
        }

        $rows = [];
        foreach ((array) config('scout.typesense.model-settings') as $class => $settings) {
            if ($class === SearchMetric::class) {
                continue; // the search analytics, not documents of the database
            }
            $rows[] = $this->check($typesense, new $class, (array) ($settings['collection-schema']['fields'] ?? []));
        }

        if ($this->option('json')) {
            $this->line(json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } else {
            $this->table(['Model', 'Collection', 'Stored', 'Indexed', 'Issues'], array_map(fn (array $row) => [
                class_basename($row['model']), $row['collection'], $row['stored'], $row['indexed'] ?? '-',
                $row['issues'] === [] ? 'ok' : implode('; ', $row['issues']),
            ], $rows));
        }

        return collect($rows)->contains(fn (array $row) => $row['issues'] !== []) ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @param  list<array{name: string, type: string, sort?: bool}>  $declared
     * @return array{model: class-string, collection: string, stored: int, indexed: ?int, issues: list<string>}
     */
    private function check(Typesense $typesense, Model $model, array $declared): array
    {
        if (! method_exists($model, 'searchableAs')) {
            throw new \LogicException($model::class.' is in scout.typesense.model-settings but is not Searchable');
        }
        $row = ['model' => $model::class, 'collection' => $model->searchableAs(), 'stored' => $this->stored($model), 'indexed' => null, 'issues' => []];

        try {
            $collection = $typesense->collections[$row['collection']]->retrieve();
        } catch (\Throwable) {
            $row['issues'][] = 'no collection: run scout:import';

            return $row;
        }

        $row['indexed'] = (int) $collection['num_documents'];
        $live = collect($collection['fields'] ?? [])->keyBy('name');
        foreach ($declared as $field) {
            if ($field['name'] === '.*') {
                continue;
            }
            $actual = $live->get($field['name']);
            if ($actual === null) {
                $row['issues'][] = "{$field['name']} missing";
            } elseif ($actual['type'] !== $field['type']) {
                $row['issues'][] = "{$field['name']} is {$actual['type']}, config says {$field['type']}";
            } elseif (($field['sort'] ?? false) && ! ($actual['sort'] ?? false)) {
                $row['issues'][] = "{$field['name']} not sortable";
            }
        }
        if ($row['issues'] !== []) {
            $row['issues'][] = 'run scout:flush + scout:import';
        }
        if ($row['indexed'] !== $row['stored']) {
            $row['issues'][] = "{$row['stored']} stored, {$row['indexed']} indexed";
        }

        return $row;
    }

    /** What should be in the index: Profile leaves out the users only a list mentioned (Profile::shouldBeSearchable). */
    private function stored(Model $model): int
    {
        $query = $model->newQuery();
        if ($model instanceof Profile) {
            $query->where('summary_only', '!=', true);
        }

        return $query->count();
    }
}

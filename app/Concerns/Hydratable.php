<?php

namespace App\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * A model that may be only partly loaded: GraphQL fields it already knows answer without I/O, the rest is
 * loaded by `@hydrate`. The using model declares the field lists as constants:
 * BY_ID (fields that need only the id), SUMMARY (fields a MyAnimeList list page carries) and LIST_COUNTERS (the
 * document attributes a list page may refresh in a full document: the numbers, not the text).
 * A model whose list items are not `mal_id` plus fields named like the document overrides summaryKey() and
 * summaryFields().
 * The known set lives on the instance only: it is never an attribute, so it does not reach toArray(), JSON or Mongo.
 * Requires HasCrawlerSync on the same model (the key column and the canonical key come from it).
 */
trait Hydratable
{
    /** @var string[]|null GraphQL field names; ['*'] = every field; null = derive from the loaded document */
    private ?array $known = null;

    /**
     * A node built from a citation, with no database access.
     *
     * @param  array<string, mixed>  $attributes  raw document attributes
     * @param  string[]  $known  the GraphQL fields those attributes answer
     */
    public static function stub(array $attributes, array $known): static
    {
        $model = new static; // @phpstan-ignore new.static (every model using the trait is final in practice: no subclass changes the constructor)
        $model->setRawAttributes($attributes);
        $model->known = $known;

        return $model;
    }

    /**
     * Stores an item of a MyAnimeList list page (top, search, seasonal, a genre or producer page; serialized). What is
     * not stored becomes a summary-only document; what is stored keeps what it has: a document with the detail page
     * only gets LIST_COUNTERS refreshed (a list's dates and texts are coarser than the detail page's), one without it
     * takes every list field. It never turns a full document back into a summary.
     *
     * @param  array<string, mixed>  $item  the key and whatever else the list page carries
     */
    public static function upsertSummary(array $item): static
    {
        $key = static::summaryKey($item);
        $column = static::keyColumn();
        $fields = array_filter(static::summaryFields($item), fn ($value) => $value !== null);

        $model = static::query()->firstOrNew([$column => $key]);
        if (! $model->exists) {
            $model->forceFill([
                'request_hash' => static::canonicalKey($key),
                'createdAt' => now(),
                'modifiedAt' => now(),
                'summary_only' => true,
            ]);
        } elseif ($model->getAttribute('summary_only') !== true) {
            $fields = Arr::only($fields, static::LIST_COUNTERS);
        }
        $model->fill($fields)->save();

        return $model;
    }

    /** What a list item is stored under: its `mal_id`, or whatever else names the entity (a username). */
    protected static function summaryKey(array $item): int|string
    {
        return (int) $item['mal_id'];
    }

    /**
     * The document attributes a serialized list item carries; null values are dropped.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    protected static function summaryFields(array $item): array
    {
        return Arr::except($item, ['mal_id']);
    }

    /**
     * A date range of a list page (`start_date`, `end_date`) as the document stores it (`aired`, `published`).
     *
     * @param  array<string, mixed>  $item
     * @return array{from: ?string, to: ?string, prop: array{from: array<string, ?int>, to: array<string, ?int>}, string: null}
     */
    protected static function listDateRange(array $item): array
    {
        [$from, $to] = [self::listDate($item['start_date'] ?? null), self::listDate($item['end_date'] ?? null)];

        return ['from' => $from['iso'], 'to' => $to['iso'], 'prop' => ['from' => $from['prop'], 'to' => $to['prop']], 'string' => null];
    }

    /**
     * A date of a list page: `2024-04-03T...`, `Apr 2024` or `2024`.
     *
     * @return array{iso: ?string, prop: array{day: ?int, month: ?int, year: ?int}}
     */
    private static function listDate(?string $date): array
    {
        if (preg_match('/^(\d{4})-(\d\d)-(\d\d)/', (string) $date, $m)) {
            [$year, $month, $day] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('/^(?:([A-Za-z]{3}) )?(\d{4})$/', (string) $date, $m)) {
            [$year, $month, $day] = [(int) $m[2], $m[1] === '' ? null : (date_parse($m[1])['month'] ?: null), null];
        } else {
            return ['iso' => null, 'prop' => ['day' => null, 'month' => null, 'year' => null]];
        }

        return [
            'iso' => Carbon::create($year, $month ?? 1, $day ?? 1)->toIso8601String(),
            'prop' => ['day' => $day, 'month' => $month, 'year' => $year],
        ];
    }

    /** The column a node is looked up by: the crawl key of the model, `mal_id` unless it says otherwise. */
    public static function keyColumn(): string
    {
        return static::crawlKeyColumn();
    }

    /** What `@hydrate` batches the nodes by, and what loads their document. */
    public function hydrationKey(): int|string
    {
        $column = static::keyColumn();

        return $column === 'mal_id' ? (int) $this->getAttribute('mal_id') : (string) $this->getAttribute($column);
    }

    /** The node a global id names (the value of `keyColumn()`): only the id, no database access. */
    public static function stubFor(int|string $key): static
    {
        return static::stub([static::keyColumn() => $key], []);
    }

    public function knows(string $graphqlField): bool
    {
        return in_array($graphqlField, static::BY_ID, true) || $this->isKnown($graphqlField);
    }

    public function knowsFromSummary(string $field): bool
    {
        return in_array($field, static::SUMMARY, true);
    }

    public function markKnown(string ...$fields): void
    {
        $this->known = array_values(array_unique([...($this->known ?? []), ...$fields]));
    }

    /** Becomes the stored document: same attributes, and knows as much as the document does. */
    public function hydrateFrom(Model $document): void
    {
        $this->setRawAttributes($document->getAttributes(), true);
        $this->exists = true;
        $this->known = null;
    }

    private function isKnown(string $field): bool
    {
        $known = $this->known ?? (($this->attributes['summary_only'] ?? false) === true ? static::SUMMARY : ['*']);

        return in_array('*', $known, true) || in_array($field, $known, true);
    }
}

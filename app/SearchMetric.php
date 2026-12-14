<?php
namespace App;
use MongoDB\BSON\ObjectId;
use Laravel\Scout\Builder;

class SearchMetric extends \App\JikanApiModel
{
    use \App\Concerns\JikanSearchable;

    protected $table = 'search_metrics';

    protected $appends = ['hits'];

    protected $fillable = ["search_term", "request_count", "hits", "hits_count", "index_name"];

    protected $hidden = ["_id"];

    public function searchableAs(): string
    {
        return "jikan_search_metrics";
    }

    public function toSearchableArray()
    {
        return [
            "id" => (string) $this->_id,
            "search_term" => $this->search_term,
            "request_count" => $this->request_count,
            "hits" => $this->hits,
            "hits_count" => $this->hits_count,
            "index_name" => $this->index_name
        ];
    }



    public function getScoutKey(): mixed
    {
        return (string) $this->_id;
    }

    public function getScoutKeyName(): mixed
    {
        return '_id';
    }

    public function getKeyType(): string
    {
        return 'string';
    }


    public function queryScoutModelsByIds(Builder $builder, array $ids): \Laravel\Scout\Builder|\Illuminate\Database\Eloquent\Builder
    {
        $query = static::usesSoftDelete()
            ? $this->withTrashed() : $this->newQuery();

        if ($builder->queryCallback) {
            call_user_func($builder->queryCallback, $query);
        }

        $whereIn = in_array($this->getKeyType(), ['int', 'integer']) ?
            'whereIntegerInRaw' :
            'whereIn';

        return $query->{$whereIn}(
            $this->getScoutKeyName(), array_map(fn ($x) => new ObjectId($x), $ids)
        );
    }
}

<?php

namespace App\Features;

use App\Contracts\RequestHandler;
use App\Models\JikanApiModel;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;

/**
 * @template TRequest of Data
 * @template TResponse of ResourceCollection|JsonResource|Response
 *
 * @implements RequestHandler<TRequest, TResponse>
 */
abstract class QueryRandomItemHandler implements RequestHandler
{
    public function __construct(protected readonly JikanApiModel $model) {}

    /**
     * {@inheritDoc}
     */
    public function handle($request)
    {
        $results = $this->model->newQuery()->random();

        // nothing indexed yet: answer 404 instead of crashing on a null resource (as upstream jikan-rest#614)
        if ($results->isEmpty()) {
            abort(404);
        }

        return $this->resource($results);
    }

    abstract protected function resource(Collection $results): JsonResource;
}

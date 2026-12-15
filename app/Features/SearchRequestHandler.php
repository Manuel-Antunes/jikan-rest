<?php

namespace App\Features;

use App\Concerns\ResolvesPaginatorParams;
use App\Contracts\DataRequest;
use App\Contracts\RequestHandler;
use App\Models\JikanApiModel;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Laravel\Scout\Builder as ScoutBuilder;

/**
 * @template TRequest of DataRequest<TResponse>
 * @template TResponse of ResourceCollection|JsonResource|Response
 *
 * @implements RequestHandler<TRequest, TResponse>
 */
abstract class SearchRequestHandler implements RequestHandler
{
    use ResolvesPaginatorParams;

    /**
     * @param  JikanApiModel  $model  a prototype of the searched model
     */
    public function __construct(private readonly JikanApiModel $model) {}

    /**
     * {@inheritDoc}
     */
    public function handle($request)
    {
        // note: ->all() doesn't transform the dto, all the parsed data is returned as it was parsed. (and validated)
        $requestData = collect($request->all());
        $prohibitedSearchCharacters = collect(["\n", '\\n', "\r", "\t", "\0", '%0A']);
        if (in_array($requestData->get('q', ''), $prohibitedSearchCharacters->toArray())
            || $prohibitedSearchCharacters->filter(fn ($value) => strpos($requestData->get('q', ''), $value) !== false)->count() > 0) {
            throw ValidationException::withMessages([
                'q' => 'The q parameter cannot contain any of the following characters: \\n, \\r, \\t, \\0, %0A',
            ]);
        }
        $params = $this->prepareOrderByParam($requestData);
        ['limit' => $limit, 'page' => $page] = $this->getPaginatorParams($params->get('limit'), $params->get('page'));

        // a plain listing (no text, or a "starts with" letter instead of it) never needs the search engine
        $paginator = (string) $params->get('q') !== '' && ! $params->has('letter')
            ? $this->search($params)->paginate($limit, 'page', $page)
            : $this->listing($params)->paginate($limit, ['*'], 'page', $page);

        return $this->renderResponse($paginator);
    }

    /**
     * The search runs in the configured Scout engine; the REST filters are applied to the documents it finds.
     */
    private function search(Collection $params): ScoutBuilder
    {
        $search = $this->model::search($params->get('q'))
            ->query(fn (Builder $query) => $query->filter($params->except(['order_by', 'sort'])));

        if ($params->get('order_by')) {
            $search->orderBy($params->get('order_by'), (string) $params->get('sort') === 'desc' ? 'desc' : 'asc');
        }

        return $search;
    }

    private function listing(Collection $params): Builder
    {
        $query = $this->model->newQuery()->filter($params);

        return $params->has('order_by') ? $query : $query->orderBy('mal_id');
    }

    /**
     * @return TResponse
     */
    abstract protected function renderResponse(LengthAwarePaginator $paginator);

    protected function prepareOrderByParam(Collection $requestData): Collection
    {
        if ($requestData->has('order_by') && ! is_null($requestData->get('order_by'))) {
            $requestData->offsetSet('order_by', $requestData->get('order_by')->label);

            return $requestData;
        }

        return $requestData;
    }
}

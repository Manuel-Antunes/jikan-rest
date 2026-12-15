<?php

namespace App\Features;

use App\Concerns\ResolvesPaginatorParams;
use App\Contracts\RequestHandler;
use App\Dto\QueryTopPeopleCommand;
use App\Http\Resources\V4\PersonCollection;
use App\Models\Person;

/**
 * @implements RequestHandler<QueryTopPeopleCommand, PersonCollection>
 */
class QueryTopPeopleHandler implements RequestHandler
{
    use ResolvesPaginatorParams;

    /**
     * @param  QueryTopPeopleCommand  $request
     *
     * @returns PersonCollection
     */
    public function handle($request): PersonCollection
    {
        $requestParams = collect($request->all());
        ['limit' => $limit, 'page' => $page] = $this->getPaginatorParams($requestParams->get('limit'), $requestParams->get('page'));
        $topItemsQuery = Person::query()->top()->filter($requestParams);

        $results = $topItemsQuery->paginate($limit, ['*'], 'page', $page);

        return new PersonCollection($results);
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return QueryTopPeopleCommand::class;
    }
}

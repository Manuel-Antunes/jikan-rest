<?php

namespace App\Features;

use App\Concerns\ResolvesPaginatorParams;
use App\Contracts\RequestHandler;
use App\Dto\QueryTopCharactersCommand;
use App\Http\Resources\V4\CharacterCollection;
use App\Models\Character;

/**
 * @implements RequestHandler<QueryTopCharactersCommand, CharacterCollection>
 */
final class QueryTopCharactersHandler implements RequestHandler
{
    use ResolvesPaginatorParams;

    /**
     * @param  QueryTopCharactersCommand  $request
     */
    public function handle($request): CharacterCollection
    {
        $requestParams = collect($request->all());
        ['limit' => $limit, 'page' => $page] = $this->getPaginatorParams($requestParams->get('limit'), $requestParams->get('page'));
        $topItemsQuery = Character::query()->top()->filter($requestParams);

        $results = $topItemsQuery->paginate($limit, ['*'], 'page', $page);

        return new CharacterCollection($results);
    }

    public function requestClass(): string
    {
        return QueryTopCharactersCommand::class;
    }
}

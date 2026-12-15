<?php

namespace App\Features;

use App\Contracts\RequestHandler;
use App\Dto\QueryAnimeSchedulesCommand;
use App\Http\Resources\V4\AnimeCollection;
use App\Models\Anime;

/**
 * @implements RequestHandler<QueryAnimeSchedulesCommand, AnimeCollection>
 */
final class QueryAnimeSchedulesHandler implements RequestHandler
{
    /**
     * {@inheritDoc}
     */
    public function handle($request)
    {
        $requestParams = collect($request->all());
        $limit = $requestParams->get('limit');
        $results = Anime::query()->currentlyAiring($request->filter);
        // apply sfw, kids and unapproved filters
        /** @noinspection PhpUndefinedMethodInspection */
        $results = $results->filter($requestParams);
        $results = $results->paginate(
            $limit,
            ['*'],
            null,
            $request->page
        );

        $animeCollection = new AnimeCollection(
            $results
        );
        $response = $animeCollection->response();

        return $response->addJikanCacheFlags($request->getFingerPrint());
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return QueryAnimeSchedulesCommand::class;
    }
}

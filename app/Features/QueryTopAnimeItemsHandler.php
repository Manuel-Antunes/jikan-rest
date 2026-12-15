<?php

namespace App\Features;

use App\Concerns\ResolvesPaginatorParams;
use App\Contracts\RequestHandler;
use App\Dto\QueryTopAnimeItemsCommand;
use App\Enums\TopAnimeFilterEnum;
use App\Http\Resources\V4\AnimeCollection;
use App\Models\Anime;

/**
 * @implements RequestHandler<QueryTopAnimeItemsCommand, AnimeCollection>
 */
final class QueryTopAnimeItemsHandler implements RequestHandler
{
    use ResolvesPaginatorParams;

    /**
     * @param  QueryTopAnimeItemsCommand  $request
     *
     * @returns AnimeCollection
     */
    public function handle($request): AnimeCollection
    {
        $requestParams = collect($request->all());
        ['limit' => $limit, 'page' => $page] = $this->getPaginatorParams($requestParams->get('limit'), $requestParams->get('page'));
        /**
         * @var ?TopAnimeFilterEnum $filterType
         */
        $filterType = $requestParams->has('filter') ? $request->filter : null;
        $builder = match ($filterType) {
            TopAnimeFilterEnum::airing() => Anime::query()->topAiring(),
            TopAnimeFilterEnum::upcoming() => Anime::query()->topUpcoming(),
            TopAnimeFilterEnum::bypopularity() => Anime::query()->orderByPopularity(),
            TopAnimeFilterEnum::favorite() => Anime::query()->orderByFavoriteCount(),
            default => Anime::query()->orderByScore()
        };

        $builder = $builder->filter($requestParams);

        return new AnimeCollection(
            $builder->paginate($limit, ['*'], 'page', $page)
        );
    }

    public function requestClass(): string
    {
        return QueryTopAnimeItemsCommand::class;
    }
}

<?php

namespace App\Features;

use App\Concerns\ResolvesPaginatorParams;
use App\Contracts\RequestHandler;
use App\Dto\QueryTopMangaItemsCommand;
use App\Enums\TopMangaFilterEnum;
use App\Http\Resources\V4\MangaCollection;
use App\Models\Manga;

/**
 * @implements RequestHandler<QueryTopMangaItemsCommand, MangaCollection>
 */
class QueryTopMangaItemsHandler implements RequestHandler
{
    use ResolvesPaginatorParams;

    /**
     * @param  QueryTopMangaItemsCommand  $request
     *
     * @returns MangaCollection
     */
    public function handle($request): MangaCollection
    {
        $requestParams = collect($request->all());
        ['limit' => $limit, 'page' => $page] = $this->getPaginatorParams($requestParams->get('limit'), $requestParams->get('page'));
        /**
         * @var ?TopMangaFilterEnum $filterType
         */
        $filterType = $requestParams->has('filter') ? $request->filter : null;
        $builder = match ($filterType) {
            TopMangaFilterEnum::publishing() => Manga::query()->topPublishing(),
            TopMangaFilterEnum::upcoming() => Manga::query()->topUpcoming(),
            TopMangaFilterEnum::bypopularity() => Manga::query()->orderByPopularity(),
            TopMangaFilterEnum::favorite() => Manga::query()->orderByFavoriteCount(),
            default => Manga::query()->orderByScore()
        };

        $builder = $builder->filter($requestParams);

        return new MangaCollection(
            $builder->paginate($limit, ['*'], 'page', $page)
        );
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return QueryTopMangaItemsCommand::class;
    }
}

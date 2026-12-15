<?php

namespace App\Features;

use App\Contracts\RequestHandler;
use App\Dto\GenreListCommand;
use App\Enums\GenreFilterEnum;
use App\Http\Resources\V4\GenreCollection;
use App\Models\JikanApiModel;

/**
 * @template TRequest of GenreListCommand
 *
 * @implements RequestHandler<TRequest, GenreCollection>
 */
abstract class GenreListHandler implements RequestHandler
{
    /**
     * @param  JikanApiModel  $model  a GenreAnime or GenreManga prototype (models using HasGenreGroups)
     */
    public function __construct(private readonly JikanApiModel $model) {}

    /**
     * @param  GenreListCommand  $request
     *
     * @returns GenreCollection
     */
    public function handle($request): GenreCollection
    {
        $requestParams = collect($request->all());
        /**
         * @var ?GenreFilterEnum $filterParam
         */
        $filterParam = $requestParams->has('filter') ? $request->filter : null;

        $results = match ($filterParam) {
            GenreFilterEnum::genres() => $this->model->newQuery()->get(),
            GenreFilterEnum::explicit_genres() => $this->model::explicitGenres(),
            GenreFilterEnum::themes() => $this->model::themes(),
            GenreFilterEnum::demographics() => $this->model::demographics(),
            default => $this->model::withAllGroups()
        };

        return new GenreCollection($results);
    }
}

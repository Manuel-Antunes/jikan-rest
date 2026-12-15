<?php

namespace App\Features;

use App\Contracts\RequestHandler;
use App\Dto\LookupDataCommand;
use App\GraphQL\Exceptions\CatalogNotFoundException;
use App\Models\JikanApiModel;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Http\Response;

/**
 * @template TRequest of LookupDataCommand<TResponse>
 * @template TResponse of ResourceCollection|JsonResource|Response
 *
 * @implements RequestHandler<TRequest, TResponse>
 */
abstract class ItemLookupHandler implements RequestHandler
{
    /** @var class-string<JikanApiModel> the model (using HasCrawlerSync) the item is read from */
    protected string $model;

    /**
     * @param  TRequest|LookupDataCommand<TResponse>  $request
     * @return TResponse
     *
     * @throws CatalogNotFoundException
     */
    public function handle($request)
    {
        // REST answers the full page: a document written from a MAL list (summary_only) is crawled again
        $item = $this->model::resolveFresh($request->id, requireDetail: true);

        return $this->resource($item)->response()->addJikanCacheFlags($request->getFingerPrint(), $item->modifiedAt);
    }

    abstract protected function resource(JikanApiModel $results): JsonResource;
}

<?php

namespace App\Features;

use App\Contracts\DataRequest;
use App\Contracts\RequestHandler;
use App\Http\Resources\V4\ResultsResource;
use App\Models\JikanApiModel;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

/**
 * A request answered by one stored MyAnimeList document (a CachedDocument, or the Profile of a user), crawled when
 * missing or expired.
 *
 * @template TRequest of DataRequest<TResponse>
 * @template TResponse of ResourceCollection|JsonResource|Response
 *
 * @implements RequestHandler<TRequest, TResponse>
 */
abstract class DocumentLookupHandler implements RequestHandler
{
    /**
     * {@inheritDoc}
     */
    public function handle($request)
    {
        return $this->renderResponse($request->getFingerPrint(), $this->document(collect($request->all())));
    }

    abstract protected function document(Collection $requestParams): JikanApiModel;

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new ResultsResource($results);
    }

    /**
     * @return TResponse
     */
    protected function renderResponse(string $requestFingerPrint, JikanApiModel $results)
    {
        return $this->resource($results)->response()->addJikanCacheFlags($requestFingerPrint, $results->modifiedAt);
    }
}

<?php

namespace App\Features;

use App\Dto\ProducerExternalLookupCommand;
use App\Http\Resources\V4\ExternalLinksResource;
use App\Models\JikanApiModel;
use App\Models\Producers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<ProducerExternalLookupCommand, JsonResponse>
 */
final class ProducerExternalLookupHandler extends ItemLookupHandler
{
    protected string $model = Producers::class;

    public function requestClass(): string
    {
        return ProducerExternalLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new ExternalLinksResource($results);
    }
}

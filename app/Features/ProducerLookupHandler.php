<?php

namespace App\Features;

use App\Dto\ProducerLookupCommand;
use App\Http\Resources\V4\ProducerResource;
use App\Models\JikanApiModel;
use App\Models\Producers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<ProducerLookupCommand, JsonResponse>
 */
final class ProducerLookupHandler extends ItemLookupHandler
{
    protected string $model = Producers::class;

    public function requestClass(): string
    {
        return ProducerLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new ProducerResource($results);
    }
}

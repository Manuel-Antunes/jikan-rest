<?php

namespace App\Features;

use App\Dto\ProducerFullLookupCommand;
use App\Http\Resources\V4\ProducerFullResource;
use App\Models\JikanApiModel;
use App\Models\Producers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<ProducerFullLookupCommand, JsonResponse>
 */
final class ProducerFullLookupHandler extends ItemLookupHandler
{
    protected string $model = Producers::class;

    public function requestClass(): string
    {
        return ProducerFullLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new ProducerFullResource($results);
    }
}

<?php

namespace App\Features;

use App\Dto\AnimeStreamingLookupCommand;
use App\Http\Resources\V4\StreamingLinksResource;
use App\Models\Anime;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<AnimeStreamingLookupCommand, JsonResponse>
 */
final class AnimeStreamingLookupHandler extends ItemLookupHandler
{
    protected string $model = Anime::class;

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new StreamingLinksResource(
            $results
        );
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return AnimeStreamingLookupCommand::class;
    }
}

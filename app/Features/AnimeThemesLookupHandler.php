<?php

namespace App\Features;

use App\Dto\AnimeThemesLookupCommand;
use App\Http\Resources\V4\AnimeThemesResource;
use App\Models\Anime;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<AnimeThemesLookupCommand, JsonResponse>
 */
final class AnimeThemesLookupHandler extends ItemLookupHandler
{
    protected string $model = Anime::class;

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new AnimeThemesResource(
            $results
        );
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return AnimeThemesLookupCommand::class;
    }
}

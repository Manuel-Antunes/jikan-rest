<?php

namespace App\Features;

use App\Dto\AnimeMoreInfoLookupCommand;
use App\Http\Resources\V4\MoreInfoResource;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Anime\AnimeMoreInfoRequest;

/**
 * @extends DocumentLookupHandler<AnimeMoreInfoLookupCommand, JsonResponse>
 */
final class AnimeMoreInfoLookupHandler extends DocumentLookupHandler
{
    protected function resource(JikanApiModel $results): JsonResource
    {
        return new MoreInfoResource(
            $results
        );
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return AnimeMoreInfoLookupCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');

        return CachedDocument::resolve(
            'anime_moreinfo',
            CachedDocument::key('anime', $id, 'moreinfo'),
            fn (MalClient $jikan, ?int $page = null) => collect(
                ['moreinfo' => $jikan->getAnimeMoreInfo(new AnimeMoreInfoRequest($id))]
            )
        );
    }
}

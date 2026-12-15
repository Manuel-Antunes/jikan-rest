<?php

namespace App\Features;

use App\Dto\AnimeEpisodesLookupCommand;
use App\Models\JikanApiModel;
use App\Support\AnimeDocuments;
use Illuminate\Support\Collection;

final class AnimeEpisodesLookupHandler extends DocumentLookupHandler
{
    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return AnimeEpisodesLookupCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');

        return AnimeDocuments::episodes((int) $id, (int) $requestParams->get('page', 1));
    }
}

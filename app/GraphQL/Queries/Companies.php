<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\CatalogListing;
use App\GraphQL\Support\Feed;
use App\Models\Producers;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Producer\ProducersRequest;

final class Companies extends CatalogListing
{
    protected function model(): string
    {
        return Producers::class;
    }

    protected function feed(): Feed
    {
        // MyAnimeList lists every company in one page
        return Feed::of(Producers::class, 'producer:list', fn (MalClient $jikan) => $jikan->getProducers(new ProducersRequest), Feed::UNPAGED, 'producers');
    }
}

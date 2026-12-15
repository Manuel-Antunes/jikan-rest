<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\CatalogListing;
use App\GraphQL\Support\Feed;
use App\Models\Magazine;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Magazine\MagazinesRequest;

final class Magazines extends CatalogListing
{
    protected function model(): string
    {
        return Magazine::class;
    }

    protected function feed(): Feed
    {
        // MyAnimeList lists every magazine in one page
        return Feed::of(Magazine::class, 'magazine:list', fn (MalClient $jikan) => $jikan->getMagazines(new MagazinesRequest), Feed::UNPAGED, 'magazines');
    }
}

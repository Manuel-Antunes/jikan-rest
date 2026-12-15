<?php

namespace App\GraphQL\Types\Company;

use App\GraphQL\Support\Feed;
use App\Models\Anime;
use App\Models\Producers;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Producer\ProducerRequest;

/** The animes of a company, as the page of MyAnimeList lists them (all in one page); the local catalog when it cannot be read. */
final class Animes
{
    public function __invoke(Producers $root, array $args): array
    {
        $id = (int) $root->getAttribute('mal_id');

        return Feed::of(Anime::class, "anime:producer:{$id}", fn (MalClient $jikan, int $page) => $jikan->getProducer(new ProducerRequest($id, $page)), Feed::UNPAGED)
            ->connection($args, fn (int $offset, int $limit): Collection => Anime::query()
                ->where(fn ($query) => $query->where('studios.mal_id', $id)->orWhere('producers.mal_id', $id)->orWhere('licensors.mal_id', $id))
                ->orderBy('members', 'desc')->skip($offset)->take($limit)->get());
    }
}

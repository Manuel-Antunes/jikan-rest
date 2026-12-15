<?php

namespace App\Http\Controllers\V4DB;

use App\Dto\QueryPopularEpisodesCommand;
use App\Dto\QueryPopularPromoVideosCommand;
use App\Dto\QueryRecentlyAddedEpisodesCommand;
use App\Dto\QueryRecentlyAddedPromoVideosCommand;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'watch_episodes',
    description: 'Watch Episodes',
    allOf: [
        new OA\Schema(ref: '#/components/schemas/pagination'),
        new OA\Schema(
            properties: [
                new OA\Property(
                    property: 'data',
                    type: 'array',
                    items: new OA\Items(
                        type: 'object',
                        properties: [
                            new OA\Property(
                                property: 'entry',
                                type: 'object',
                                ref: '#/components/schemas/anime_meta',
                            ),
                            new OA\Property(
                                property: 'episodes',
                                type: 'array',
                                description: 'Recent Episodes (max 2 listed)',
                                items: new OA\Items(
                                    type: 'object',
                                    properties: [
                                        new OA\Property(
                                            property: 'mal_id',
                                            type: 'string',
                                            description: 'MyAnimeList ID',
                                        ),
                                        new OA\Property(
                                            property: 'url',
                                            type: 'string',
                                            description: 'MyAnimeList URL',
                                        ),
                                        new OA\Property(
                                            property: 'title',
                                            type: 'string',
                                            description: 'Episode Title',
                                        ),
                                        new OA\Property(
                                            property: 'premium',
                                            type: 'boolean',
                                            description: 'For MyAnimeList Premium Users',
                                        ),
                                    ],
                                ),
                            ),
                            new OA\Property(
                                property: 'region_locked',
                                type: 'boolean',
                                description: 'Region Locked Episode',
                            ),
                        ],
                    ),
                ),
            ],
        ),
    ],
)]
#[OA\Schema(
    schema: 'watch_promos',
    description: 'Watch Promos',
    allOf: [
        new OA\Schema(ref: '#/components/schemas/pagination'),
        new OA\Schema(
            properties: [
                new OA\Property(
                    property: 'data',
                    type: 'array',
                    items: new OA\Items(
                        type: 'object',
                        properties: [
                            new OA\Property(
                                property: 'title',
                                type: 'string',
                                description: 'Promo Title',
                            ),
                            new OA\Property(
                                property: 'entry',
                                ref: '#/components/schemas/anime_meta',
                            ),
                            new OA\Property(
                                property: 'trailer',
                                ref: '#/components/schemas/trailer',
                            ),
                        ],
                    ),
                ),
            ],
        ),
    ],
)]
class WatchController extends Controller
{
    #[OA\Get(
        path: '/watch/episodes',
        operationId: 'getWatchRecentEpisodes',
        tags: ['watch'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns Recently Added Episodes',
                content: new OA\JsonContent(ref: '#/components/schemas/watch_episodes'),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function recentEpisodes(QueryRecentlyAddedEpisodesCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/watch/episodes/popular',
        operationId: 'getWatchPopularEpisodes',
        tags: ['watch'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns Popular Episodes',
                content: new OA\JsonContent(ref: '#/components/schemas/watch_episodes'),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function popularEpisodes(QueryPopularEpisodesCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/watch/promos',
        operationId: 'getWatchRecentPromos',
        tags: ['watch'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/page'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns Recently Added Promotional Videos',
                content: new OA\JsonContent(ref: '#/components/schemas/watch_promos'),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function recentPromos(QueryRecentlyAddedPromoVideosCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/watch/promos/popular',
        operationId: 'getWatchPopularPromos',
        tags: ['watch'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns Popular Promotional Videos',
                content: new OA\JsonContent(ref: '#/components/schemas/watch_promos'),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function popularPromos(QueryPopularPromoVideosCommand $command)
    {
        return $this->mediator->send($command);
    }
}

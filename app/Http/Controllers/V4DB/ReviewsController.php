<?php

namespace App\Http\Controllers\V4DB;

use App\Dto\QueryAnimeReviewsCommand;
use App\Dto\QueryMangaReviewsCommand;
use OpenApi\Attributes as OA;

class ReviewsController extends Controller
{
    #[OA\Get(
        path: '/reviews/anime',
        operationId: 'getRecentAnimeReviews',
        tags: ['reviews'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/page'),
            new OA\Parameter(ref: '#/components/parameters/preliminary'),
            new OA\Parameter(ref: '#/components/parameters/spoilers'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns recent anime reviews',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: '#/components/schemas/pagination'),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'data',
                                    type: 'array',
                                    items: new OA\Items(
                                        allOf: [
                                            new OA\Schema(ref: '#/components/schemas/anime_review'),
                                            new OA\Schema(
                                                properties: [
                                                    new OA\Property(
                                                        property: 'anime',
                                                        type: 'object',
                                                        ref: '#/components/schemas/anime_meta',
                                                    ),
                                                ],
                                            ),
                                            new OA\Schema(
                                                properties: [
                                                    new OA\Property(
                                                        property: 'user',
                                                        type: 'object',
                                                        ref: '#/components/schemas/user_meta',
                                                    ),
                                                ],
                                            ),
                                        ],
                                    ),
                                ),
                            ],
                        ),
                    ],
                ),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function anime(QueryAnimeReviewsCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/reviews/manga',
        operationId: 'getRecentMangaReviews',
        tags: ['reviews'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/page'),
            new OA\Parameter(ref: '#/components/parameters/preliminary'),
            new OA\Parameter(ref: '#/components/parameters/spoilers'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns recent manga reviews',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: '#/components/schemas/pagination'),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'data',
                                    type: 'array',
                                    items: new OA\Items(
                                        allOf: [
                                            new OA\Schema(ref: '#/components/schemas/manga_review'),
                                            new OA\Schema(
                                                properties: [
                                                    new OA\Property(
                                                        property: 'anime',
                                                        type: 'object',
                                                        ref: '#/components/schemas/manga_meta',
                                                    ),
                                                ],
                                            ),
                                            new OA\Schema(
                                                properties: [
                                                    new OA\Property(
                                                        property: 'user',
                                                        type: 'object',
                                                        ref: '#/components/schemas/user_meta',
                                                    ),
                                                ],
                                            ),
                                        ],
                                    ),
                                ),
                            ],
                        ),
                    ],
                ),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function manga(QueryMangaReviewsCommand $command)
    {
        return $this->mediator->send($command);
    }
}

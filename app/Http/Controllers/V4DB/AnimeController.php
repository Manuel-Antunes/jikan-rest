<?php

namespace App\Http\Controllers\V4DB;

use App\Dto\AnimeCharactersLookupCommand;
use App\Dto\AnimeEpisodeLookupCommand;
use App\Dto\AnimeEpisodesLookupCommand;
use App\Dto\AnimeExternalLookupCommand;
use App\Dto\AnimeForumLookupCommand;
use App\Dto\AnimeFullLookupCommand;
use App\Dto\AnimeLookupCommand;
use App\Dto\AnimeMoreInfoLookupCommand;
use App\Dto\AnimeNewsLookupCommand;
use App\Dto\AnimePicturesLookupCommand;
use App\Dto\AnimeRecommendationsLookupCommand;
use App\Dto\AnimeRelationsLookupCommand;
use App\Dto\AnimeReviewsLookupCommand;
use App\Dto\AnimeStaffLookupCommand;
use App\Dto\AnimeStatsLookupCommand;
use App\Dto\AnimeStreamingLookupCommand;
use App\Dto\AnimeThemesLookupCommand;
use App\Dto\AnimeUserUpdatesLookupCommand;
use App\Dto\AnimeVideosEpisodesLookupCommand;
use App\Dto\AnimeVideosLookupCommand;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'anime_episodes',
    description: 'Anime Episodes Resource',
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
                                property: 'mal_id',
                                type: 'integer',
                                description: 'MyAnimeList ID',
                            ),
                            new OA\Property(
                                property: 'url',
                                type: 'string',
                                description: 'MyAnimeList URL. This is the URL of the episode\'s video. If there is no video url, this will be null.',
                                nullable: true,
                            ),
                            new OA\Property(
                                property: 'title',
                                type: 'string',
                                description: 'Title',
                            ),
                            new OA\Property(
                                property: 'title_japanese',
                                type: 'string',
                                description: 'Title Japanese',
                                nullable: true,
                            ),
                            new OA\Property(
                                property: 'title_romanji',
                                type: 'string',
                                description: 'title_romanji',
                                nullable: true,
                            ),
                            new OA\Property(
                                property: 'aired',
                                type: 'string',
                                description: 'Aired Date ISO8601',
                                nullable: true,
                            ),
                            new OA\Property(
                                property: 'score',
                                type: 'float',
                                description: 'Aggregated episode score (1.00 - 5.00) based on MyAnimeList user voting',
                                minimum: 1,
                                maximum: 5,
                                nullable: true,
                            ),
                            new OA\Property(
                                property: 'filler',
                                type: 'boolean',
                                description: 'Filler episode',
                            ),
                            new OA\Property(
                                property: 'recap',
                                type: 'boolean',
                                description: 'Recap episode',
                            ),
                            new OA\Property(
                                property: 'forum_url',
                                type: 'string',
                                description: 'Episode discussion forum URL',
                                nullable: true,
                            ),
                        ],
                    ),
                ),
            ],
        ),
    ],
)]
#[OA\Schema(
    schema: 'anime_news',
    description: 'Anime News Resource',
    allOf: [
        new OA\Schema(ref: '#/components/schemas/pagination'),
        new OA\Schema(ref: '#/components/schemas/news'),
    ],
)]
#[OA\Schema(
    schema: 'anime_videos_episodes',
    description: 'Anime Videos Episodes Resource',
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
                                property: 'mal_id',
                                type: 'integer',
                                description: 'MyAnimeList ID or Episode Number',
                            ),
                            new OA\Property(
                                property: 'title',
                                type: 'string',
                                description: 'Episode Title',
                            ),
                            new OA\Property(
                                property: 'episode',
                                type: 'string',
                                description: 'Episode Subtitle',
                            ),
                            new OA\Property(
                                property: 'url',
                                type: 'string',
                                description: 'Episode Page URL',
                            ),
                            new OA\Property(
                                property: 'images',
                                ref: '#/components/schemas/common_images',
                            ),
                        ],
                    ),
                ),
            ],
        ),
    ],
)]
#[OA\Response(
    response: 400,
    description: 'Error: Bad request. When required parameters were not supplied.',
)]
class AnimeController extends Controller
{
    #[OA\Get(
        path: '/anime/{id}/full',
        operationId: 'getAnimeFullById',
        tags: ['anime'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns complete anime resource data',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/anime_full'),
                    ],
                ),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function full(AnimeFullLookupCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/anime/{id}',
        operationId: 'getAnimeById',
        tags: ['anime'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns anime resource',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/anime'),
                    ],
                ),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function main(AnimeLookupCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/anime/{id}/characters',
        operationId: 'getAnimeCharacters',
        tags: ['anime'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns anime characters resource',
                content: new OA\JsonContent(ref: '#/components/schemas/anime_characters'),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function characters(AnimeCharactersLookupCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/anime/{id}/staff',
        operationId: 'getAnimeStaff',
        tags: ['anime'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns anime staff resource',
                content: new OA\JsonContent(ref: '#/components/schemas/anime_staff'),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function staff(AnimeStaffLookupCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/anime/{id}/episodes',
        operationId: 'getAnimeEpisodes',
        tags: ['anime'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
            ),
            new OA\Parameter(ref: '#/components/parameters/page'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns a list of anime episodes',
                content: new OA\JsonContent(ref: '#/components/schemas/anime_episodes'),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function episodes(AnimeEpisodesLookupCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/anime/{id}/episodes/{episode}',
        operationId: 'getAnimeEpisodeById',
        tags: ['anime'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
            ),
            new OA\Parameter(
                name: 'episode',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns a single anime episode resource',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'data',
                            ref: '#/components/schemas/anime_episode',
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
    public function episode(AnimeEpisodeLookupCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/anime/{id}/news',
        operationId: 'getAnimeNews',
        tags: ['anime'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
            ),
            new OA\Parameter(ref: '#/components/parameters/page'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns a list of news articles related to the entry',
                content: new OA\JsonContent(ref: '#/components/schemas/anime_news'),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function news(AnimeNewsLookupCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/anime/{id}/forum',
        operationId: 'getAnimeForum',
        tags: ['anime'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
            ),
            new OA\Parameter(
                name: 'filter',
                in: 'query',
                required: false,
                description: 'Filter topics',
                schema: new OA\Schema(type: 'string', enum: ['all', 'episode', 'other']),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns a list of forum topics related to the entry',
                content: new OA\JsonContent(ref: '#/components/schemas/forum'),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function forum(AnimeForumLookupCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/anime/{id}/videos',
        operationId: 'getAnimeVideos',
        tags: ['anime'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns videos related to the entry',
                content: new OA\JsonContent(ref: '#/components/schemas/anime_videos'),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function videos(AnimeVideosLookupCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/anime/{id}/videos/episodes',
        operationId: 'getAnimeVideosEpisodes',
        tags: ['anime'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
            ),
            new OA\Parameter(ref: '#/components/parameters/page'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns episode videos related to the entry',
                content: new OA\JsonContent(ref: '#/components/schemas/anime_videos_episodes'),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function videosEpisodes(AnimeVideosEpisodesLookupCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/anime/{id}/pictures',
        operationId: 'getAnimePictures',
        tags: ['anime'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns pictures related to the entry',
                content: new OA\JsonContent(ref: '#/components/schemas/pictures_variants'),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function pictures(AnimePicturesLookupCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/anime/{id}/statistics',
        operationId: 'getAnimeStatistics',
        tags: ['anime'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns anime statistics',
                content: new OA\JsonContent(ref: '#/components/schemas/anime_statistics'),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function stats(AnimeStatsLookupCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/anime/{id}/moreinfo',
        operationId: 'getAnimeMoreInfo',
        tags: ['anime'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns anime statistics',
                content: new OA\JsonContent(ref: '#/components/schemas/moreinfo'),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function moreInfo(AnimeMoreInfoLookupCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/anime/{id}/recommendations',
        operationId: 'getAnimeRecommendations',
        tags: ['anime'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns anime recommendations',
                content: new OA\JsonContent(ref: '#/components/schemas/entry_recommendations'),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function recommendations(AnimeRecommendationsLookupCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/anime/{id}/userupdates',
        operationId: 'getAnimeUserUpdates',
        tags: ['anime'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
            ),
            new OA\Parameter(ref: '#/components/parameters/page'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns a list of users who have added/updated/removed the entry on their list',
                content: new OA\JsonContent(ref: '#/components/schemas/anime_userupdates'),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function userupdates(AnimeUserUpdatesLookupCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/anime/{id}/reviews',
        operationId: 'getAnimeReviews',
        tags: ['anime'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
            ),
            new OA\Parameter(ref: '#/components/parameters/page'),
            new OA\Parameter(ref: '#/components/parameters/preliminary'),
            new OA\Parameter(ref: '#/components/parameters/spoilers'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns anime reviews',
                content: new OA\JsonContent(ref: '#/components/schemas/anime_reviews'),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function reviews(AnimeReviewsLookupCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/anime/{id}/relations',
        operationId: 'getAnimeRelations',
        tags: ['anime'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns anime relations',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(ref: '#/components/schemas/relation'),
                        ),
                    ],
                ),
            ),
        ],
    )]
    public function relations(AnimeRelationsLookupCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/anime/{id}/themes',
        operationId: 'getAnimeThemes',
        tags: ['anime'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns anime themes',
                content: new OA\JsonContent(ref: '#/components/schemas/anime_themes'),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function themes(AnimeThemesLookupCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/anime/{id}/external',
        operationId: 'getAnimeExternal',
        tags: ['anime'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns anime external links',
                content: new OA\JsonContent(ref: '#/components/schemas/external_links'),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function external(AnimeExternalLookupCommand $command)
    {
        return $this->mediator->send($command);
    }

    #[OA\Get(
        path: '/anime/{id}/streaming',
        operationId: 'getAnimeStreaming',
        tags: ['anime'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Returns anime streaming links',
                content: new OA\JsonContent(ref: '#/components/schemas/external_links'),
            ),
            new OA\Response(
                response: 400,
                description: 'Error: Bad request. When required parameters were not supplied.',
            ),
        ],
    )]
    public function streaming(AnimeStreamingLookupCommand $command)
    {
        return $this->mediator->send($command);
    }
}

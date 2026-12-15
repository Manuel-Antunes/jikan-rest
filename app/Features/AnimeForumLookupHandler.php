<?php

namespace App\Features;

use App\Dto\AnimeForumLookupCommand;
use App\Enums\AnimeForumFilterEnum;
use App\Http\Resources\V4\ForumResource;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Anime\AnimeForumRequest;

/**
 * @extends DocumentLookupHandler<AnimeForumLookupCommand, JsonResponse>
 */
final class AnimeForumLookupHandler extends DocumentLookupHandler
{
    protected function resource(JikanApiModel $results): JsonResource
    {
        return new ForumResource(
            $results
        );
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return AnimeForumLookupCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');
        $topic = $requestParams->get('filter', AnimeForumFilterEnum::all()->value);

        return CachedDocument::resolve(
            'anime_forum',
            CachedDocument::key('anime', $id, 'forum', $topic),
            fn (MalClient $jikan, ?int $page = null) => collect(
                ['topics' => $jikan->getAnimeForum(new AnimeForumRequest($id, $topic))]
            )
        );
    }
}

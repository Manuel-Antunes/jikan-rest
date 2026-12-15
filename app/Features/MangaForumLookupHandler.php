<?php

namespace App\Features;

use App\Dto\MangaForumLookupCommand;
use App\Http\Resources\V4\ForumResource;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Manga\MangaForumRequest;

/**
 * @extends DocumentLookupHandler<MangaForumLookupCommand, JsonResponse>
 */
final class MangaForumLookupHandler extends DocumentLookupHandler
{
    public function requestClass(): string
    {
        return MangaForumLookupCommand::class;
    }

    protected function resource(JikanApiModel $results): JsonResource
    {
        return new ForumResource($results);
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        $id = $requestParams->get('id');
        $filter = $requestParams->get('filter');

        return CachedDocument::resolve(
            'manga_forum',
            CachedDocument::key('manga', $id, 'forum', $filter),
            fn (MalClient $jikan, ?int $page = null) => collect(
                ['topics' => $jikan->getMangaForum(new MangaForumRequest($id, $filter))]
            )
        );
    }
}

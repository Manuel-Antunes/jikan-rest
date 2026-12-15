<?php

namespace App\Features;

use App\Dto\QueryMangaListOfUserCommand;
use App\Http\Resources\V4\UserProfileMangaListCollection;
use App\Http\Resources\V4\UserProfileMangaListResource;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\User\UserMangaListRequest;

/**
 * @extends DocumentLookupHandler<QueryMangaListOfUserCommand, JsonResponse>
 */
final class QueryMangaListOfUserHandler extends DocumentLookupHandler
{
    /**
     * @param  QueryMangaListOfUserCommand  $request
     */
    public function handle($request)
    {
        $requestParams = collect([
            'username' => $request->username,
            'jikanParserRequest' => $request->toJikanParserRequest(),
        ]);
        $requestFingerPrint = $request->getFingerPrint();
        $results = $this->document($requestParams);

        return $this->renderResponse($requestFingerPrint, $results);
    }

    public function resource(JikanApiModel $results): JsonResource
    {
        $listResults = $results['manga'];
        foreach ($listResults as &$result) {
            $result = (new UserProfileMangaListResource($result));
        }

        return new UserProfileMangaListCollection($listResults);
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return QueryMangaListOfUserCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        /**
         * @var UserMangaListRequest $jikanParserRequest
         */
        $jikanParserRequest = $requestParams->get('jikanParserRequest');

        return CachedDocument::resolve(
            'users_mangalist',
            CachedDocument::key('users', $requestParams->get('username'), 'mangalist', sha1($jikanParserRequest->getPath())),
            fn (MalClient $jikan, ?int $page = null) => ['manga' => $jikan->getUserMangaList($jikanParserRequest)],
            $requestParams->get('page', 1)
        );
    }
}

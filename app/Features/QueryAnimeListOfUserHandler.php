<?php

namespace App\Features;

use App\Dto\QueryAnimeListOfUserCommand;
use App\Http\Resources\V4\UserProfileAnimeListCollection;
use App\Http\Resources\V4\UserProfileAnimeListResource;
use App\Models\CachedDocument;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\User\UserAnimeListRequest;

/**
 * @extends DocumentLookupHandler<QueryAnimeListOfUserCommand, JsonResponse>
 */
final class QueryAnimeListOfUserHandler extends DocumentLookupHandler
{
    /**
     * @param  QueryAnimeListOfUserCommand  $request
     * @return JsonResponse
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
        if (count($results['anime']) === 0) {
            return new UserProfileAnimeListCollection([]);
        }

        $listResults = $results['anime'];
        foreach ($listResults as &$result) {
            $result = (new UserProfileAnimeListResource($result));
        }

        return new UserProfileAnimeListCollection($listResults);
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return QueryAnimeListOfUserCommand::class;
    }

    protected function document(Collection $requestParams): JikanApiModel
    {
        /**
         * @var UserAnimeListRequest $jikanParserRequest
         */
        $jikanParserRequest = $requestParams->get('jikanParserRequest');

        return CachedDocument::resolve(
            'users_animelist',
            CachedDocument::key('users', $requestParams->get('username'), 'animelist', sha1($jikanParserRequest->getPath())),
            fn (MalClient $jikan, ?int $page = null) => ['anime' => $jikan->getUserAnimeList($jikanParserRequest)],
            $requestParams->get('page', 1)
        );
    }
}

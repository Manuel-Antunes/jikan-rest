<?php

namespace App\Features;

use App\Models\JikanApiModel;
use App\Models\Profile;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

/**
 * @template TRequest
 *
 * @extends DocumentLookupHandler<TRequest, JsonResponse>
 */
abstract class UserLookupHandler extends DocumentLookupHandler
{
    protected function document(Collection $requestParams): JikanApiModel
    {
        // REST answers the full profile: a document written from a MyAnimeList list (summary_only) is crawled again
        return Profile::resolveFresh($requestParams->get('username'), requireDetail: true);
    }
}

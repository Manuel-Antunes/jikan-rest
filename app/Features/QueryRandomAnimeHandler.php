<?php

namespace App\Features;

use App\Contracts\RequestHandler;
use App\Dto\QueryRandomAnimeCommand;
use App\Http\Resources\V4\AnimeResource;
use App\Models\Anime;
use Spatie\LaravelData\Optional;

/**
 * @implements RequestHandler<QueryRandomAnimeCommand, AnimeResource>
 */
final class QueryRandomAnimeHandler implements RequestHandler
{
    /**
     * {@inheritDoc}
     */
    public function handle($request): AnimeResource
    {
        $queryable = Anime::query();

        $o = Optional::create();
        $sfwParam = $request->sfw === $o ? false : $request->sfw;
        $unapprovedParam = $request->unapproved === $o ? false : $request->unapproved;

        $item = $queryable->random(1, $sfwParam, $unapprovedParam)->first();

        // nothing indexed yet: answer 404 instead of crashing on a null resource (as upstream jikan-rest#614)
        if ($item === null) {
            abort(404);
        }

        return new AnimeResource($item);
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return QueryRandomAnimeCommand::class;
    }
}

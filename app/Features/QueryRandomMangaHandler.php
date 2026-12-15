<?php

namespace App\Features;

use App\Contracts\RequestHandler;
use App\Dto\QueryRandomMangaCommand;
use App\Http\Resources\V4\MangaResource;
use App\Models\Manga;
use Spatie\LaravelData\Optional;

/**
 * @implements RequestHandler<QueryRandomMangaCommand, MangaResource>
 */
final class QueryRandomMangaHandler implements RequestHandler
{
    /**
     * {@inheritDoc}
     */
    public function handle($request)
    {
        $queryable = Manga::query();

        $o = Optional::create();
        $sfwParam = $request->sfw === $o ? false : $request->sfw;
        $unapprovedParam = $request->unapproved === $o ? false : $request->unapproved;

        $item = $queryable->random(1, $sfwParam, $unapprovedParam)->first();

        // nothing indexed yet: answer 404 instead of crashing on a null resource (as upstream jikan-rest#614)
        if ($item === null) {
            abort(404);
        }

        return new MangaResource($item);
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return QueryRandomMangaCommand::class;
    }
}

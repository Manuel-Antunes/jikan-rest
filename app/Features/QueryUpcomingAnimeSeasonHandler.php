<?php

namespace App\Features;

use App\Dto\QueryUpcomingAnimeSeasonCommand;
use App\Enums\AnimeTypeEnum;
use App\Models\Anime;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * @extends QueryAnimeSeasonHandlerBase<QueryUpcomingAnimeSeasonCommand>
 */
final class QueryUpcomingAnimeSeasonHandler extends QueryAnimeSeasonHandlerBase
{
    public function requestClass(): string
    {
        return QueryUpcomingAnimeSeasonCommand::class;
    }

    protected function getSeasonItems($request, ?AnimeTypeEnum $type): Builder
    {
        return Anime::query()->upcomingSeason($type);
    }
}

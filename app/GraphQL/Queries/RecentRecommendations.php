<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\CommunityList;
use App\Models\CachedDocument;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Recommendations\RecentRecommendationsRequest;
use Nuwave\Lighthouse\Execution\ResolveInfo;

/** `GET /recommendations/{anime|manga}`: `recommendations:{type}:{page}`. */
final class RecentRecommendations
{
    /** @param  array{type: string, first?: ?int, after?: ?string}  $args */
    public function __invoke(mixed $root, array $args, mixed $context, ResolveInfo $info): mixed
    {
        $type = strtolower($args['type']);

        return (new CommunityList(
            'recommendations',
            fn (int $page): string => CachedDocument::key('recommendations', $type, $page),
            fn (int $page): \Closure => fn (MalClient $jikan) => $jikan->getRecentRecommendations(new RecentRecommendationsRequest($type, $page)),
            fn (array $recommendation): array => ['node' => $recommendation],
        ))->connection(['first' => $args['first'] ?? 25] + $args, $info);
    }
}

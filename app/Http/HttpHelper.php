<?php

namespace App\Http;

use Illuminate\Http\Request;

class HttpHelper
{
    public static function resolveRequestFingerprint(Request $request): string
    {
        return sprintf('request:%s:%s', self::requestType($request), self::getRequestUriHash($request));
    }

    public static function hasError($response): bool
    {
        return isset($response->original['error']);
    }

    public static function requestType(Request $request): string
    {
        $requestType = $request->segments()[1];
        if (! \in_array($request->segments()[0], ['v1', 'v2', 'v3', 'v4'])) {
            $requestType = $request->segments()[0];
        }

        return $requestType;
    }

    public static function requestCacheExpiry(string $requestType): int
    {
        $requestType = strtolower($requestType);

        return (int) (config("jikan.cache_expire_by_type.{$requestType}") ?? config('jikan.default_cache_expire'));
    }

    public static function requestAPIVersion(Request $request): int
    {
        return (int) str_replace('v', '', $request->segment(1));
    }

    public static function serializeEmptyObjects(string $requestType, array $data): array
    {
        if (! ($requestType === 'anime' || $requestType === 'manga')) {
            return $data;
        }

        return self::serializeEmptyObjectsControllerLevel($data);
    }

    public static function serializeEmptyObjectsControllerLevel(array $data): array
    {
        // `related` is documented as a list of {relation, entry[]} (an empty one is `[]`, as on api.jikan.moe)
        if (isset($data['related'])) {
            $related = $data['related'];
            $data['related'] = [];

            foreach ($related as $relation => $items) {
                $data['related'][] = [
                    'relation' => $relation,
                    'entry' => $items,
                ];
            }
        }

        return $data;
    }

    public static function getRouteName(Request $request): string
    {
        $action = $request->route()?->getActionName();

        if (! is_string($action) || $action === '' || str_contains($action, 'Closure')) {
            return 'App\Undefined';
        }

        $parts = explode('\\', $action);

        return end($parts);
    }

    public static function getRequestUriHash(Request $request): string
    {
        return sha1($request->getRequestUri());
    }
}

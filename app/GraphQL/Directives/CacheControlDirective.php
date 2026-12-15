<?php

namespace App\GraphQL\Directives;

use Nuwave\Lighthouse\CacheControl\CacheControlDirective as LighthouseCacheControlDirective;

/**
 * Lighthouse's `@cacheControl` with the definition every desu subgraph composes (apps/desu-api/src/graphql/
 * cache-control.graphql). The gateway's response cache reads the directive with graphql-tools' `getDirective`, which
 * fills in a definition's defaults: Lighthouse's `maxAge: Int! = 0` would turn a `@cacheControl(scope: PRIVATE)` into
 * "never cache". Lighthouse itself reads only the arguments written (CacheControlServiceProvider), so its HTTP
 * `Cache-Control` header is unchanged; `inheritMaxAge` is left out because the gateway does not implement it.
 */
final class CacheControlDirective extends LighthouseCacheControlDirective
{
    public static function definition(): string
    {
        return /** @lang GraphQL */ <<<'GRAPHQL'
"""
Serves a query that selects this type or field from the response cache for `maxAge` seconds, until a
mutation returns an entity it contains. Nothing is cached without it.
"""
directive @cacheControl(
  """
  How long, in seconds, the response may be served from the cache.
  """
  maxAge: Int
  """
  Whose the response is: `PRIVATE` is never cached for a caller without a session.
  """
  scope: CacheControlScope
) on FIELD_DEFINITION | OBJECT

"""
Whose a cached response is.
"""
enum CacheControlScope {
  """
  Anybody's: shared by every caller without a session, in the same tenant.
  """
  PUBLIC
  """
  The caller's own.
  """
  PRIVATE
}
GRAPHQL;
    }
}

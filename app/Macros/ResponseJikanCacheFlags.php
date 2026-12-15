<?php

namespace App\Macros;

use App\Support\CacheOptions;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

/**
 * @mixin Response
 */
final class ResponseJikanCacheFlags
{
    public function __invoke(): \Closure
    {
        // $lastModified: when the stored copy was crawled, null when the answer is not one (a query over the base)
        return function (string $cacheKey, ?\DateTimeInterface $lastModified = null) {
            /**
             * @var Response $this
             */
            $modifiedAt = $lastModified?->getTimestamp() ?? 0;

            return $this
                ->header('X-Request-Fingerprint', $cacheKey)
                ->setTtl(app(CacheOptions::class)->ttl())
                ->setExpires(Carbon::createFromTimestamp(app(CacheOptions::class)->ttl() + $modifiedAt))
                ->setLastModified(Carbon::createFromTimestamp($modifiedAt));
        };
    }
}

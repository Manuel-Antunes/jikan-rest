<?php

namespace App\Concerns;

trait ScraperCacheTtl
{
    public static function cacheTtl(): int
    {
        return (int) config('jikan.default_cache_expire');
    }
}

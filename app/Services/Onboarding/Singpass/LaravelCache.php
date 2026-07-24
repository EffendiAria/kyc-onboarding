<?php

namespace App\Services\Onboarding\Singpass;

use Illuminate\Support\Facades\Cache;
use Singpass\Fapi\Cache\CacheInterface;

/**
 * Backs the shared FapiClient's discovery/JWKS caching with Laravel's cache
 * facade instead of the shared package's in-memory ArrayCache, so the cache
 * survives across requests here the same way WordPress's transient-backed
 * adapter does for the plugins.
 */
class LaravelCache implements CacheInterface
{
    public function get(string $key): mixed
    {
        return Cache::get($key);
    }

    public function set(string $key, mixed $value, int $ttlSeconds): void
    {
        Cache::put($key, $value, $ttlSeconds);
    }
}

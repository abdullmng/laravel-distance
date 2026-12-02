<?php

namespace Abdullmng\Distance\Traits;

trait CacheableRouting
{
    /**
     * Check if caching is enabled.
     */
    protected function isCacheEnabled(): bool
    {
        return config('distance.cache.enabled', true);
    }

    /**
     * Get cache duration in seconds.
     */
    protected function getCacheDuration(): int
    {
        return (int) config('distance.cache.duration', 1440) * 60;
    }

    /**
     * Generate cache key for routing.
     */
    protected function getCacheKey(string $type, string $identifier): string
    {
        $prefix = config('distance.cache.prefix', 'routing');
        $provider = strtolower(class_basename($this));

        return "{$prefix}:{$provider}:{$type}:".md5($identifier);
    }
}

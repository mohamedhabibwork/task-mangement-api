<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

trait HasCaching
{
    /**
     * Generate ETag for cache key
     */
    protected function generateEtag(string $cacheKey): string
    {
        return '"' . hash_hmac('sha256', $cacheKey, config('app.key')) . '"';
    }

    /**
     * Check if request has valid ETag and return 304 if unchanged
     */
    protected function checkEtag(Request $request, string $etag): ?JsonResponse
    {
        if ($request->header('If-None-Match') === $etag) {
            return response()->json(null, 304);
        }
        
        return null;
    }

    /**
     * Add cache headers to response
     */
    protected function addCacheHeaders(JsonResponse $response, string $etag, int $maxAge = 300, bool $isPublic = false): JsonResponse
    {
        $visibility = $isPublic ? 'public' : 'private';
        return $response
            ->header('ETag', $etag)
            ->header('Cache-Control', "{$visibility}, max-age={$maxAge}");
    }

    /**
     * Clear multiple cache keys
     */
    protected function clearCaches(array $keys): void
    {
        foreach ($keys as $key) {
            Cache::forget($key);
        }
    }

    /**
     * Generate cache key from filters
     */
    protected function generateCacheKey(string $prefix, array $filters): string
    {
        return $prefix . '_' . hash_hmac('sha256', serialize($filters), config('app.key'));
    }

    /**
     * Store cache key for later clearing
     */
    protected function storeCacheKey(string $key, int $userId): void
    {
        $cacheKeys = Cache::get("task_cache_keys_{$userId}", []);
        if (!in_array($key, $cacheKeys)) {
            $cacheKeys[] = $key;
            Cache::put("task_cache_keys_{$userId}", $cacheKeys, 3600);
        }
    }
} 
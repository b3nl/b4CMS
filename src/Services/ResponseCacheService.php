<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Events\ResponseCacheCleared;
use Carbon\CarbonImmutable;
use Illuminate\Cache\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Spatie\ResponseCache\ResponseCache;

/**
 * Empties the response cache and records when it did so; visitors' requests fill it again.
 *
 * The time of the last clear lives in the default cache store, not in the response cache store it empties.
 */
class ResponseCacheService
{
    public const string LAST_CLEAR_KEY = 'response-cache.last-clear';

    /**
     * Keeps the microseconds, so a clear is told from another one within the same second.
     */
    private const string TIME_FORMAT = 'Y-m-d\TH:i:s.uP';

    public function __construct(
        private readonly Repository $cache,
        private readonly ContentVisibilityService $contentVisibilityService,
        private readonly Dispatcher $events,
        private readonly ResponseCache $responseCache,
    ) {
        // just promotions
    }

    /**
     * Empties the response cache and records the time it was taken before, as the last clear.
     *
     * The time is taken first, so content that becomes visible while the cache is emptied counts for the next clear.
     * Dispatches `ResponseCacheCleared` once the time is recorded, so a host can empty the caches it built on top.
     *
     * @return void
     */
    public function clear(): void
    {
        $clearedAt = now();
        $this->responseCache->clear();
        // Recorded after the clear: a response cache sharing the default store would empty it too.
        $this->cache->forever(self::LAST_CLEAR_KEY, $clearedAt->format(self::TIME_FORMAT));
        $this->events->dispatch(app(ResponseCacheCleared::class, ['clearedAt' => $clearedAt->toImmutable()]));
    }

    /**
     * Empties the response cache if a post or page became visible since the last clear, or if none was recorded.
     *
     * The window starts at the recorded time, not a minute ago, so minutes the scheduler missed are caught up.
     *
     * @return bool False if nothing became visible; then the cache and the recorded time stay as they are.
     */
    public function clearIfContentBecameVisible(): bool
    {
        $lastClearAt = $this->getLastClearAt();
        $hasToClear = !($lastClearAt instanceof CarbonImmutable) || $this->hasContentBecomeVisibleSince($lastClearAt);

        if ($hasToClear) {
            $this->clear();
        }

        return $hasToClear;
    }

    /**
     * Returns when the last clear started; null if no clear was recorded (or the cache store was emptied).
     *
     * @return CarbonImmutable|null
     */
    public function getLastClearAt(): ?CarbonImmutable
    {
        $lastClearAt = $this->cache->get(self::LAST_CLEAR_KEY);

        return is_string($lastClearAt) ? CarbonImmutable::parse($lastClearAt) : null;
    }

    private function hasContentBecomeVisibleSince(CarbonImmutable $lastClearAt): bool
    {
        return $this->contentVisibilityService->hasContentBecomeVisibleBetween($lastClearAt, CarbonImmutable::now());
    }
}

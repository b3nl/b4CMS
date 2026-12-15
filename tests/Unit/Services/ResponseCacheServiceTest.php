<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Events\ResponseCacheCleared;
use b4CMS\Models\{Page, Post};
use b4CMS\Services\ResponseCacheService;
use b4CMS\Tests\Concerns\CachesTheHomePage;
use b4CMS\Tests\TestCase;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;

final class ResponseCacheServiceTest extends TestCase
{
    use CachesTheHomePage;
    use RefreshDatabase;

    private function getService(): ResponseCacheService
    {
        return app(ResponseCacheService::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->registerTheCachedHomePage();
    }

    public function testCatchesUpAfterMissedMinutes(): void
    {
        Carbon::setTestNow('2026-12-04 10:00:00');
        $this->getService()->clear();
        Post::factory()->create(['published_at' => '2026-12-04 11:45:00']);
        Carbon::setTestNow('2026-12-04 12:00:00');
        $this->cacheTheHomePage();

        self::assertTrue($this->getService()->clearIfContentBecameVisible());
        self::assertFalse($this->isTheHomePageCached());
    }

    public function testClearEmptiesTheResponseCacheAndRecordsTheTime(): void
    {
        $this->freezeTime();
        Post::factory()->create();
        $this->cacheTheHomePage();

        $this->getService()->clear();

        self::assertFalse($this->isTheHomePageCached());
        self::assertEquals(Carbon::now(), $this->getService()->getLastClearAt());
    }

    public function testClearFiresResponseCacheCleared(): void
    {
        Event::fake([ResponseCacheCleared::class]);
        Carbon::setTestNow('2026-12-04 12:00:00.123456');
        // The container would build a CarbonImmutable of its own: the event must carry the time of the clear.
        app()->bind(CarbonImmutable::class, static fn (): CarbonImmutable => CarbonImmutable::parse('2000-01-01'));

        $this->getService()->clear();

        Event::assertDispatched(
            ResponseCacheCleared::class,
            static fn (ResponseCacheCleared $event): bool => $event->clearedAt->format('Y-m-d H:i:s.u')
                === '2026-12-04 12:00:00.123456',
        );
        Event::assertDispatchedTimes(ResponseCacheCleared::class, 1);
    }

    public function testClearsWhenAPageBecameVisibleSinceTheLastClear(): void
    {
        Carbon::setTestNow('2026-12-04 12:00:00');
        $this->getService()->clear();
        Page::factory()->create(['published_at' => '2026-12-04 12:20:00']);
        Carbon::setTestNow('2026-12-04 12:25:00');
        $this->cacheTheHomePage();

        self::assertTrue($this->getService()->clearIfContentBecameVisible());
        self::assertFalse($this->isTheHomePageCached());
    }

    public function testClearsWhenAPostBecameVisibleSinceTheLastClear(): void
    {
        Carbon::setTestNow('2026-12-04 12:00:00');
        $this->getService()->clear();
        Post::factory()->create(['published_at' => '2026-12-04 12:20:00']);
        Carbon::setTestNow('2026-12-04 12:25:00');
        $this->cacheTheHomePage();

        self::assertTrue($this->getService()->clearIfContentBecameVisible());
        self::assertFalse($this->isTheHomePageCached());
        self::assertEquals(Carbon::now(), $this->getService()->getLastClearAt());
    }

    public function testClearsWhenNothingWasRecorded(): void
    {
        $this->freezeTime();
        Post::factory()->create();
        $this->cacheTheHomePage();

        self::assertTrue($this->getService()->clearIfContentBecameVisible());
        self::assertFalse($this->isTheHomePageCached());
        self::assertEquals(Carbon::now(), $this->getService()->getLastClearAt());
    }

    public function testConstants(): void
    {
        self::assertSame('response-cache.last-clear', ResponseCacheService::LAST_CLEAR_KEY);
    }

    public function testDoesNothingWhenNothingBecameVisible(): void
    {
        Carbon::setTestNow('2026-12-04 12:00:00');
        Post::factory()->create(['published_at' => '2026-12-04 11:00:00']);
        Post::factory()->create(['published_at' => '2026-12-04 13:00:00']);
        $this->getService()->clear();
        $this->cacheTheHomePage();
        $lastClearAt = $this->getService()->getLastClearAt();
        Carbon::setTestNow('2026-12-04 12:05:00');

        self::assertFalse($this->getService()->clearIfContentBecameVisible());
        self::assertTrue($this->isTheHomePageCached());
        self::assertEquals($lastClearAt, $this->getService()->getLastClearAt());
    }

    public function testGetLastClearAtIsNullBeforeTheFirstClear(): void
    {
        self::assertNull($this->getService()->getLastClearAt());
    }

    public function testGetLastClearAtKeepsTheMicroseconds(): void
    {
        Carbon::setTestNow('2026-12-04 12:00:00.123456');

        $this->getService()->clear();

        self::assertSame('2026-12-04 12:00:00.123456', $this->getService()->getLastClearAt()?->format('Y-m-d H:i:s.u'));
    }
}

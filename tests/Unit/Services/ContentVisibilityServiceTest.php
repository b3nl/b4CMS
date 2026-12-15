<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Models\{Page, Post};
use b4CMS\Services\ContentVisibilityService;
use b4CMS\Tests\TestCase;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

final class ContentVisibilityServiceTest extends TestCase
{
    use RefreshDatabase;

    private function hasContentBecomeVisibleInTheWindow(): bool
    {
        return app(ContentVisibilityService::class)->hasContentBecomeVisibleBetween(
            CarbonImmutable::parse('2026-12-04 12:04:00'),
            CarbonImmutable::parse('2026-12-04 12:05:00'),
        );
    }

    protected function setUp(): void
    {
        parent::setUp();

        config(['b4cms.scheduled_post_margin' => 15]);
    }

    public function testAPageCrossingItsListingTimeCounts(): void
    {
        Page::factory()->create(['published_at' => '2026-12-04 12:20:00']);

        self::assertTrue($this->hasContentBecomeVisibleInTheWindow());
    }

    public function testAPostCrossingItsListingTimeCounts(): void
    {
        Post::factory()->create(['published_at' => '2026-12-04 12:20:00']);

        self::assertTrue($this->hasContentBecomeVisibleInTheWindow());
    }

    public function testContentOutsideTheWindowDoesNotCount(): void
    {
        Post::factory()->create(['published_at' => '2026-12-04 12:19:00']);
        Page::factory()->create(['published_at' => '2026-12-04 12:21:00']);

        self::assertFalse($this->hasContentBecomeVisibleInTheWindow());
    }
}
